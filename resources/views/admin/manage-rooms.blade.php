@extends('layouts.admin')

@section('title', 'Manage Rooms | LEARNOVA++')

@section('app_container_class', 'manage-rooms-page')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h4 mb-1"><i class="bi bi-door-open me-2"></i>Manage Rooms</h1>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Admin Home</a>
    </div>

    @if($success_message)
        <div class="alert alert-success alert-dismissible fade show">{{ $success_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($error_message)
        <div class="alert alert-danger">{{ $error_message }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-plus-lg me-1"></i>Add room</div>
        <div class="card-body">
            <form method="post" action="{{ route('admin.manage-rooms') }}" class="row g-3">
                @csrf
                <input type="hidden" name="form_action" value="add_room">
                <div class="col-md-4">
                    <label class="form-label">Room code <span class="text-danger">*</span></label>
                    <input type="text" name="room_code" class="form-control" placeholder="e.g. 101, Lab A" required maxlength="50">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Building</label>
                    <input type="text" name="building" class="form-control" placeholder="Optional" maxlength="120">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Capacity</label>
                    <input type="number" name="capacity" class="form-control" min="1" placeholder="—">
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <input type="text" name="description" class="form-control" placeholder="Optional" maxlength="255">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Save room</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-list-ul me-1"></i>Rooms</div>
        <div class="card-body p-0">
            @if(empty($rooms_list))
                <p class="text-muted p-4 mb-0">No rooms yet. Add one above.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Building</th>
                                <th>Capacity</th>
                                <th>Notes</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rooms_list as $r)
                                <tr>
                                    <td><strong>{{ $r['room_code'] ?? '' }}</strong></td>
                                    <td>{{ $r['building'] ?? '—' }}</td>
                                    <td>{{ $r['capacity'] !== null && $r['capacity'] !== '' ? (int) $r['capacity'] : '—' }}</td>
                                    <td class="small text-muted">{{ $r['description'] ?? '' }}</td>
                                    <td><span class="badge bg-{{ ($r['status'] ?? '') === 'active' ? 'success' : 'secondary' }}">{{ $r['status'] ?? '' }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRoomModal"
                                            data-id="{{ (int) $r['id'] }}"
                                            data-code="{{ e($r['room_code'] ?? '') }}"
                                            data-building="{{ e($r['building'] ?? '') }}"
                                            data-description="{{ e($r['description'] ?? '') }}"
                                            data-capacity="{{ $r['capacity'] !== null && $r['capacity'] !== '' ? (int) $r['capacity'] : '' }}"
                                            data-status="{{ e($r['status'] ?? 'active') }}"
                                        >Edit</button>
                                        <form method="post" action="{{ route('admin.manage-rooms') }}" class="d-inline" onsubmit="return confirm('Delete this room?');">
                                            @csrf
                                            <input type="hidden" name="form_action" value="delete_room">
                                            <input type="hidden" name="room_id" value="{{ (int) $r['id'] }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="modal fade" id="editRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="{{ route('admin.manage-rooms') }}">
                @csrf
                <input type="hidden" name="form_action" value="update_room">
                <input type="hidden" name="room_id" id="edit_room_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit room</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Room code</label>
                        <input type="text" name="room_code" id="edit_room_code" class="form-control" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Building</label>
                        <input type="text" name="building" id="edit_building" class="form-control" maxlength="120">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacity</label>
                        <input type="number" name="capacity" id="edit_capacity" class="form-control" min="1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="description" id="edit_description" class="form-control" maxlength="255">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var modal = document.getElementById('editRoomModal');
  if (!modal) return;
  modal.addEventListener('show.bs.modal', function (e) {
    var btn = e.relatedTarget;
    if (!btn || !btn.dataset) return;
    document.getElementById('edit_room_id').value = btn.dataset.id || '';
    document.getElementById('edit_room_code').value = btn.dataset.code || '';
    document.getElementById('edit_building').value = btn.dataset.building || '';
    document.getElementById('edit_description').value = btn.dataset.description || '';
    document.getElementById('edit_capacity').value = btn.dataset.capacity || '';
    document.getElementById('edit_status').value = btn.dataset.status || 'active';
  });
})();
</script>
@endpush
