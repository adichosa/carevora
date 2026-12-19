<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Scheduling</p><h1 class="h3 page-heading mb-1">Appointments</h1><p class="text-secondary mb-0">Review and manage patient bookings.</p></div>
        <a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-calendar-plus me-1" aria-hidden="true"></i> New appointment</a>
    </div>
    <form class="row g-2 mb-3" method="get" action="<?= site_url($routeBase) ?>">
        <div class="col-sm-6 col-md-3"><label class="visually-hidden" for="date">Appointment date</label><input class="form-control" id="date" type="date" name="date" value="<?= esc($date) ?>"></div>
        <div class="col-sm-6 col-md-3"><label class="visually-hidden" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $option): ?><option value="<?= esc($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $option))) ?></option><?php endforeach ?></select></div>
        <div class="col-sm-8 col-md-4"><label class="visually-hidden" for="search">Search appointments</label><input class="form-control" id="search" type="search" name="search" value="<?= esc($search) ?>" placeholder="Appointment no., patient, or doctor"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
        <?php if ($date !== '' || $status !== '' || $search !== ''): ?><div class="col-auto"><a class="btn btn-light" href="<?= site_url($routeBase) ?>">Clear</a></div><?php endif ?>
    </form>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Appointment</th><th>Patient</th><th>Doctor / branch</th><th>Date / time</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($appointments as $appointment): ?><tr>
            <td class="fw-semibold"><?= esc($appointment['appointment_no']) ?><div class="small text-secondary"><?= esc(ucwords(str_replace('_', ' ', $appointment['booking_source']))) ?></div></td>
            <td><?= esc(trim($appointment['patient_first_name'] . ' ' . $appointment['patient_last_name'])) ?><div class="small text-secondary"><?= esc($appointment['patient_no']) ?></div></td>
            <td><?= esc(trim($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name'])) ?><div class="small text-secondary"><?= esc($appointment['branch_name']) ?></div></td>
            <td><?= esc($appointment['appointment_date']) ?><div class="small text-secondary"><?= esc(substr($appointment['start_time'], 0, 5)) ?>–<?= esc(substr($appointment['end_time'], 0, 5)) ?></div></td>
            <td><span class="badge text-bg-<?= in_array($appointment['status'], ['confirmed', 'checked_in', 'in_progress'], true) ? 'success' : (in_array($appointment['status'], ['cancelled', 'no_show'], true) ? 'danger' : 'secondary') ?>"><?= esc(ucwords(str_replace('_', ' ', $appointment['status']))) ?></span></td>
            <td class="text-end"><div class="d-inline-flex gap-1"><a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $appointment['id'] . '/edit') ?>" aria-label="Edit appointment <?= esc($appointment['appointment_no']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a><?php if (in_array($appointment['status'], ['checked_in', 'in_progress'], true)): ?><form method="post" action="<?= site_url(str_replace('/appointments', '/patient-encounters/from-appointment', $routeBase) . '/' . $appointment['id']) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-success" type="submit" title="Open or start patient encounter"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i><span class="visually-hidden">Open encounter</span></button></form><?php endif ?></div></td>
        </tr><?php endforeach ?>
        <?php if (! $appointments): ?><tr><td colspan="6" class="py-5 text-center text-secondary">No appointments match these filters.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
