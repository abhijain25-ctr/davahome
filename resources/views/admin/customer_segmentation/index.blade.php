@extends('layouts.app')

@section('title', 'Customer Segmentation - Groups & Tags - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-tags-fill text-primary me-2"></i> Customer Segmentation Engine</h4>
            <p class="text-muted small mb-0">Manage customer groups and custom tags for CRM classification and patient care targeting.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newGroupModal">
                <i class="bi bi-folder-plus me-1"></i> Create Group
            </button>
            <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newTagModal">
                <i class="bi bi-tag-fill me-1"></i> Create Tag
            </button>
        </div>
    </div>

    <!-- STATS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">TOTAL CUSTOMERS</span>
                        <h2 class="fw-bold text-primary m-0 font-monospace">{{ $totalCustomers }}</h2>
                        <small class="text-muted extra-small"><i class="bi bi-people me-1"></i> Registered Master Records</small>
                    </div>
                    <div class="p-3 bg-primary-subtle text-primary rounded-circle fs-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-info h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">GROUPED CUSTOMERS</span>
                        <h2 class="fw-bold text-info m-0 font-monospace">{{ $groupedCount }}</h2>
                        <small class="text-info fw-semibold extra-small"><i class="bi bi-folder-check me-1"></i> Assigned Primary Group</small>
                    </div>
                    <div class="p-3 bg-info-subtle text-info rounded-circle fs-3">
                        <i class="bi bi-folder-symlink"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-success h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">TAGGED CUSTOMERS</span>
                        <h2 class="fw-bold text-success m-0 font-monospace">{{ $taggedCount }}</h2>
                        <small class="text-success fw-semibold extra-small"><i class="bi bi-tags me-1"></i> Has >= 1 Custom Tag</small>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-circle fs-3">
                        <i class="bi bi-tags-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dh-card shadow-sm border-start border-4 border-warning h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">ACTIVE GROUPS / TAGS</span>
                        <h2 class="fw-bold text-warning m-0 font-monospace">{{ $groups->where('status', 'ACTIVE')->count() }} / {{ $tags->where('status', 'ACTIVE')->count() }}</h2>
                        <small class="text-warning fw-semibold extra-small"><i class="bi bi-check-circle me-1"></i> Active Definitions</small>
                    </div>
                    <div class="p-3 bg-warning-subtle text-warning rounded-circle fs-3">
                        <i class="bi bi-sliders"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN SEGMENTATION TABLES -->
    <div class="row g-4">
        <!-- CUSTOMER GROUPS -->
        <div class="col-md-6">
            <div class="card dh-card shadow-sm h-100">
                <div class="card-header bg-light d-flex align-items-center justify-content-between py-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-folder2-open me-2 text-primary"></i> Customer Groups</h6>
                    <span class="badge bg-primary-subtle text-primary border">{{ count($groups) }} Groups Defined</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Group Name</th>
                                    <th>Code</th>
                                    <th class="text-center">Members</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($groups as $g)
                                    <tr>
                                        <td>
                                            <strong class="text-dark d-block">{{ $g->name }}</strong>
                                            @if($g->description)
                                                <small class="text-muted">{{ Str::limit($g->description, 40) }}</small>
                                            @endif
                                        </td>
                                        <td><code class="text-primary">{{ $g->code }}</code></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-light border font-monospace fw-bold px-2 py-0" onclick="viewMembers('group', {{ $g->id }})">
                                                {{ $g->customers_count }}
                                            </button>
                                        </td>
                                        <td class="text-center">
                                            @if($g->status === 'ACTIVE')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border">INACTIVE</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" onclick="editGroup({{ json_encode($g) }})">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-info" onclick="viewMembers('group', {{ $g->id }})" title="View Members">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No customer groups created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- CUSTOMER TAGS -->
        <div class="col-md-6">
            <div class="card dh-card shadow-sm h-100">
                <div class="card-header bg-light d-flex align-items-center justify-content-between py-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-tags me-2 text-success"></i> Custom Tags</h6>
                    <span class="badge bg-success-subtle text-success border">{{ count($tags) }} Tags Defined</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Tag Name</th>
                                    <th>Slug</th>
                                    <th class="text-center">Members</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tags as $t)
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-6 px-2 py-1 me-1">{{ $t->name }}</span>
                                            @if($t->description)
                                                <small class="text-muted d-block extra-small mt-1">{{ Str::limit($t->description, 40) }}</small>
                                            @endif
                                        </td>
                                        <td><code class="text-success">{{ $t->slug }}</code></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-light border font-monospace fw-bold px-2 py-0" onclick="viewMembers('tag', {{ $t->id }})">
                                                {{ $t->customers_count }}
                                            </button>
                                        </td>
                                        <td class="text-center">
                                            @if($t->status === 'ACTIVE')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border">INACTIVE</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" onclick="editTag({{ json_encode($t) }})">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-info" onclick="viewMembers('tag', {{ $t->id }})" title="View Members">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No custom tags created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: CREATE GROUP -->
<div class="modal fade" id="newGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.customer-segmentation.groups.store') }}" class="modal-content">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-folder-plus me-2"></i> Create Customer Group</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Group Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Chronic Care, Wholesale, Corporate">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Group Code / Identifier</label>
                    <input type="text" name="code" class="form-control" placeholder="Optional slug code (auto-generated if empty)">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Brief note on target segment eligibility"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="ACTIVE" selected>ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">Save Group</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT GROUP -->
<div class="modal fade" id="editGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editGroupForm" action="" class="modal-content">
            @csrf
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i> Edit Customer Group</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Group Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="editGroupName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Group Code</label>
                    <input type="text" name="code" id="editGroupCode" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" id="editGroupDescription" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" id="editGroupStatus" class="form-select">
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                    <small class="text-muted extra-small">Deactivating soft-retires group without deleting assigned customers.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-dark fw-bold">Update Group</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CREATE TAG -->
<div class="modal fade" id="newTagModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.customer-segmentation.tags.store') }}" class="modal-content">
            @csrf
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-tag-fill me-2"></i> Create Custom Tag</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tag Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. VIP, Senior Citizen, Diabetic, Follow-up">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tag Slug</label>
                    <input type="text" name="slug" class="form-control" placeholder="Optional identifier slug (auto-generated if empty)">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Purpose or criteria for this tag"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="ACTIVE" selected>ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold">Save Tag</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT TAG -->
<div class="modal fade" id="editTagModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editTagForm" action="" class="modal-content">
            @csrf
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i> Edit Custom Tag</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tag Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="editTagName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tag Slug</label>
                    <input type="text" name="slug" id="editTagSlug" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" id="editTagDescription" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" id="editTagStatus" class="form-select">
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                    <small class="text-muted extra-small">Deactivating soft-retires tag without removing existing history.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-dark fw-bold">Update Tag</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: VIEW MEMBERS -->
<div class="modal fade" id="membersModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title fw-bold" id="membersModalTitle"><i class="bi bi-people-fill me-2"></i> Assigned Customers</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Customer Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Registered Date</th>
                            </tr>
                        </thead>
                        <tbody id="membersTableBody">
                            <tr><td colspan="4" class="text-center text-muted py-4">Loading members...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function editGroup(group) {
    document.getElementById('editGroupForm').action = '/admin/customer-segmentation/groups/' + group.id;
    document.getElementById('editGroupName').value = group.name;
    document.getElementById('editGroupCode').value = group.code || '';
    document.getElementById('editGroupDescription').value = group.description || '';
    document.getElementById('editGroupStatus').value = group.status;
    new bootstrap.Modal(document.getElementById('editGroupModal')).show();
}

function editTag(tag) {
    document.getElementById('editTagForm').action = '/admin/customer-segmentation/tags/' + tag.id;
    document.getElementById('editTagName').value = tag.name;
    document.getElementById('editTagSlug').value = tag.slug || '';
    document.getElementById('editTagDescription').value = tag.description || '';
    document.getElementById('editTagStatus').value = tag.status;
    new bootstrap.Modal(document.getElementById('editTagModal')).show();
}

function viewMembers(type, id) {
    const modalEl = new bootstrap.Modal(document.getElementById('membersModal'));
    document.getElementById('membersTableBody').innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Loading members...</td></tr>';
    modalEl.show();

    fetch('/admin/customer-segmentation/members/' + type + '/' + id)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('membersModalTitle').innerHTML = '<i class="bi bi-people-fill me-2"></i> ' + data.title + ' (' + data.count + ')';
                let html = '';
                if (data.customers.length === 0) {
                    html = '<tr><td colspan="4" class="text-center text-muted py-4">No customers assigned to this ' + type + '.</td></tr>';
                } else {
                    data.customers.forEach(c => {
                        html += `<tr>
                            <td><strong class="text-dark">${c.name}</strong></td>
                            <td><span class="font-monospace">${c.phone || '-'}</span></td>
                            <td>${c.email || '-'}</td>
                            <td class="small text-muted">${new Date(c.created_at).toLocaleDateString()}</td>
                        </tr>`;
                    });
                }
                document.getElementById('membersTableBody').innerHTML = html;
            }
        });
}
</script>
@endsection
