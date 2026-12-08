<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerSegmentationController extends Controller
{
    /**
     * Admin Segmentation Workspace (Groups & Tags Management).
     */
    public function index(Request $request)
    {
        $groups = CustomerGroup::withCount('customers')
            ->orderBy('name')
            ->get();

        $tags = CustomerTag::withCount('customers')
            ->orderBy('name')
            ->get();

        $totalCustomers = Customer::count();
        $groupedCount = Customer::whereNotNull('group_id')->count();
        $taggedCount = Customer::has('tags')->count();

        return view('admin.customer_segmentation.index', compact(
            'groups',
            'tags',
            'totalCustomers',
            'groupedCount',
            'taggedCount'
        ));
    }

    /**
     * Store a new Customer Group.
     */
    public function storeGroup(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customer_groups,name',
            'code' => 'nullable|string|max:100|unique:customer_groups,code',
            'description' => 'nullable|string',
            'status' => 'nullable|in:ACTIVE,INACTIVE',
        ]);

        $validated['code'] = !empty($validated['code'])
            ? Str::slug($validated['code'])
            : Str::slug($validated['name']);

        // Check unique code again if auto-generated
        $existingCode = CustomerGroup::where('code', $validated['code'])->exists();
        if ($existingCode) {
            $validated['code'] = $validated['code'] . '-' . rand(100, 999);
        }

        $validated['status'] = $validated['status'] ?? 'ACTIVE';
        $validated['created_by'] = Auth::id();

        $group = CustomerGroup::create($validated);

        log_activity('Customer Segmentation', 'Group Created', "Created customer group '{$group->name}' (Code: {$group->code}).");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Group '{$group->name}' created successfully.", 'group' => $group]);
        }

        return redirect()->back()->with('success', "Customer group '{$group->name}' created successfully.");
    }

    /**
     * Update an existing Customer Group.
     */
    public function updateGroup(Request $request, $id)
    {
        $group = CustomerGroup::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customer_groups,name,' . $id,
            'code' => 'nullable|string|max:100|unique:customer_groups,code,' . $id,
            'description' => 'nullable|string',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        if (!empty($validated['code'])) {
            $validated['code'] = Str::slug($validated['code']);
        }

        $oldStatus = $group->status;
        $validated['updated_by'] = Auth::id();

        $group->update($validated);

        $action = ($oldStatus !== $group->status && $group->status === 'INACTIVE') ? 'Group Deactivated' : 'Group Edited';
        log_activity('Customer Segmentation', $action, "Updated customer group '{$group->name}' (Status: {$group->status}).");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Group '{$group->name}' updated successfully.", 'group' => $group]);
        }

        return redirect()->back()->with('success', "Customer group '{$group->name}' updated successfully.");
    }

    /**
     * Store a new Customer Tag.
     */
    public function storeTag(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customer_tags,name',
            'slug' => 'nullable|string|max:100|unique:customer_tags,slug',
            'description' => 'nullable|string',
            'status' => 'nullable|in:ACTIVE,INACTIVE',
        ]);

        $validated['slug'] = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        // Check unique slug if auto-generated
        if (CustomerTag::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $validated['slug'] . '-' . rand(100, 999);
        }

        $validated['status'] = $validated['status'] ?? 'ACTIVE';
        $validated['created_by'] = Auth::id();

        $tag = CustomerTag::create($validated);

        log_activity('Customer Segmentation', 'Tag Created', "Created customer tag '{$tag->name}' (Slug: {$tag->slug}).");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Tag '{$tag->name}' created successfully.", 'tag' => $tag]);
        }

        return redirect()->back()->with('success', "Customer tag '{$tag->name}' created successfully.");
    }

    /**
     * Update an existing Customer Tag.
     */
    public function updateTag(Request $request, $id)
    {
        $tag = CustomerTag::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customer_tags,name,' . $id,
            'slug' => 'nullable|string|max:100|unique:customer_tags,slug,' . $id,
            'description' => 'nullable|string',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        if (!empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        $oldStatus = $tag->status;
        $validated['updated_by'] = Auth::id();

        $tag->update($validated);

        $action = ($oldStatus !== $tag->status && $tag->status === 'INACTIVE') ? 'Tag Deactivated' : 'Tag Edited';
        log_activity('Customer Segmentation', $action, "Updated customer tag '{$tag->name}' (Status: {$tag->status}).");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Tag '{$tag->name}' updated successfully.", 'tag' => $tag]);
        }

        return redirect()->back()->with('success', "Customer tag '{$tag->name}' updated successfully.");
    }

    /**
     * Assign or change Customer Primary Group.
     */
    public function assignGroup(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $validated = $request->validate([
            'group_id' => 'nullable|exists:customer_groups,id',
        ]);

        $oldGroupId = $customer->group_id;
        $newGroupId = $validated['group_id'] ?? null;

        if ($oldGroupId == $newGroupId) {
            return response()->json(['success' => true, 'message' => 'No group change detected.']);
        }

        $customer->group_id = $newGroupId;
        $customer->save();

        $groupName = $newGroupId ? CustomerGroup::find($newGroupId)->name : 'None';
        log_activity('Customer Segmentation', 'Customer Group Changed', "Assigned customer '{$customer->name}' (ID: {$customer->id}) to group '{$groupName}'.");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Customer group updated to '{$groupName}'.",
                'group_id' => $newGroupId,
                'group_name' => $groupName
            ]);
        }

        return redirect()->back()->with('success', "Customer group updated successfully.");
    }

    /**
     * Attach Tag to Customer (Many-to-Many).
     */
    public function attachTag(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $validated = $request->validate([
            'tag_id' => 'required|exists:customer_tags,id',
        ]);

        $tag = CustomerTag::findOrFail($validated['tag_id']);

        if ($customer->tags()->where('customer_tags.id', $tag->id)->exists()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => "Tag '{$tag->name}' is already assigned to this customer."], 422);
            }
            return redirect()->back()->with('error', "Tag '{$tag->name}' is already assigned to this customer.");
        }

        $customer->tags()->attach($tag->id, [
            'assigned_by' => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        log_activity('Customer Segmentation', 'Customer Tagged', "Attached tag '{$tag->name}' to customer '{$customer->name}' (ID: {$customer->id}).");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Tag '{$tag->name}' assigned to customer.",
                'tag' => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ]
            ]);
        }

        return redirect()->back()->with('success', "Tag '{$tag->name}' assigned successfully.");
    }

    /**
     * Detach Tag from Customer.
     */
    public function detachTag(Request $request, $customerId, $tagId)
    {
        $customer = Customer::findOrFail($customerId);
        $tag = CustomerTag::findOrFail($tagId);

        if (!$customer->tags()->where('customer_tags.id', $tag->id)->exists()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => "Tag '{$tag->name}' is not assigned to this customer."], 404);
            }
            return redirect()->back()->with('error', "Tag '{$tag->name}' is not assigned to this customer.");
        }

        $customer->tags()->detach($tag->id);

        log_activity('Customer Segmentation', 'Customer Untagged', "Removed tag '{$tag->name}' from customer '{$customer->name}' (ID: {$customer->id}).");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Tag '{$tag->name}' removed from customer."
            ]);
        }

        return redirect()->back()->with('success', "Tag '{$tag->name}' removed successfully.");
    }

    /**
     * Get Customers assigned to a Group or Tag.
     */
    public function getMembers(Request $request, $type, $id)
    {
        if ($type === 'group') {
            $group = CustomerGroup::findOrFail($id);
            $customers = Customer::where('group_id', $group->id)
                ->select('id', 'name', 'phone', 'email', 'created_at')
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'type' => 'group',
                'title' => "Customers in Group: {$group->name}",
                'count' => $customers->count(),
                'customers' => $customers
            ]);
        } elseif ($type === 'tag') {
            $tag = CustomerTag::findOrFail($id);
            $customers = $tag->customers()
                ->select('customers.id', 'customers.name', 'customers.phone', 'customers.email', 'customers.created_at')
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'type' => 'tag',
                'title' => "Customers with Tag: {$tag->name}",
                'count' => $customers->count(),
                'customers' => $customers
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid segmentation type.'], 400);
    }
}
