<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase text-primary fw-semibold small mb-1">Clinic settings</p><h1 class="h3 page-heading mb-1">Clinic schedules</h1><p class="text-secondary mb-0"><?= esc($tenant['company_name']) ?> · Days use Sunday 0 through Saturday 6</p></div>
        <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url($routeBase . '/new') ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add schedule</a><?php endif ?>
    </div>
    <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Branch</th><th>Day</th><th>Hours</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($schedules as $schedule): ?><tr>
            <td class="fw-semibold"><?= esc($schedule['branch_name']) ?> <span class="text-secondary small">(<?= esc($schedule['branch_code']) ?>)</span></td>
            <td><?= esc($days[(int) $schedule['day_of_week']] ?? 'Unknown') ?></td>
            <td><?= $schedule['is_closed'] ? '—' : esc(substr((string) $schedule['opening_time'], 0, 5) . '–' . substr((string) $schedule['closing_time'], 0, 5)) ?></td>
            <td><span class="badge text-bg-<?= $schedule['is_closed'] ? 'secondary' : 'success' ?>"><?= $schedule['is_closed'] ? 'Closed' : 'Open' ?></span></td>
            <td><div class="d-flex justify-content-end gap-2"><?php if ($canManage): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url($routeBase . '/' . $schedule['id'] . '/edit') ?>" aria-label="Edit schedule"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" action="<?= site_url($routeBase . '/' . $schedule['id'] . '/delete') ?>" onsubmit="return confirm('Delete this schedule?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete schedule"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form>
            <?php endif ?></div></td>
        </tr><?php endforeach ?>
        <?php if (! $schedules): ?><tr><td colspan="5" class="py-5 text-center text-secondary">No schedules found. Add a branch first, then set its weekly hours.</td></tr><?php endif ?>
        </tbody></table>
    </div></div><?php if ($pager->getPageCount() > 1): ?><div class="card-footer bg-white"><?= $pager->links() ?></div><?php endif ?></div>
<?= $this->endSection() ?>
