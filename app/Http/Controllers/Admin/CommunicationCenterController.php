<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CommunicationService;
use App\Models\CommunicationLog;
use App\Models\CommunicationTemplate;
use App\Models\CustomerCommunicationPreference;
use App\Models\PromotionalCampaign;
use App\Models\Outlet;

class CommunicationCenterController extends Controller
{
    protected CommunicationService $commService;

    public function __construct(CommunicationService $commService)
    {
        $this->commService = $commService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = CommunicationLog::with(['customer', 'outlet'])->orderBy('id', 'desc');

        // Outlet Scoping: Non-admin staff only see their own outlet logs
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            $outletId = $user->outlet_id ?? null;
            $query->where('outlet_id', $outletId);
        } elseif ($request->filled('outlet_id')) {
            $query->where('outlet_id', $request->input('outlet_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->input('channel'));
        }

        $logs = $query->paginate(20);
        $templates = CommunicationTemplate::orderBy('code', 'asc')->get();
        $outlets = Outlet::where('status', 'Active')->get();

        return view('admin.communication.index', compact('logs', 'templates', 'outlets'));
    }

    public function resend(Request $request, $id)
    {
        try {
            $newLog = $this->commService->resendMessage((int)$id, Auth::user());
            return redirect()->back()->with('success', "Message resent successfully. New Log ID #{$newLog->id}. Status: {$newLog->status}.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function templates()
    {
        $templates = CommunicationTemplate::orderBy('code', 'asc')->get();
        return view('admin.communication.templates', compact('templates'));
    }

    public function updateTemplate(Request $request, $id)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'UNAUTHORIZED ACCESS: Only authorized Admin users can edit communication templates.');
        }

        $request->validate([
            'body_template' => 'required|string',
        ]);

        $tpl = CommunicationTemplate::findOrFail($id);
        $tpl->update([
            'body_template' => $request->input('body_template'),
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->back()->with('success', "Communication template '{$tpl->code}' updated successfully.");
    }
}
