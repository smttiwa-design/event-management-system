<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');
$search = mb_substr(trim(get_text('q')), 0, 200);
$sort = get_text('sort', 'newest');
$sortSql = match ($sort) {
    'name' => 'u.name ASC', 'uid' => 'u.id ASC',
    'college' => 'u.college ASC', 'email' => 'u.email ASC',
    'oldest' => 'u.created_at ASC', default => 'u.created_at DESC',
};
$params = [];
$where = '1=1';
if ($search !== '') {
    $where .= ' AND (u.name LIKE ? OR CONCAT("EMS-", LPAD(u.id,8,"0")) LIKE ? OR u.college LIKE ? OR u.email LIKE ?)';
    $params = array_fill(0, 4, '%' . $search . '%');
}
$statement = db()->prepare("SELECT u.id, u.name, u.roll_number, u.college, u.email, u.phone, u.role, u.created_at, COUNT(r.id) activity_count FROM users u LEFT JOIN event_registrations r ON r.user_id = u.id WHERE {$where} GROUP BY u.id ORDER BY {$sortSql}");
$statement->execute($params);
$users = $statement->fetchAll();
$photoVersions = profile_photo_versions(array_column($users, 'id'));
$pageTitle = 'Manage users';
render_header($pageTitle);
?>
<section class="dashboard-head container"><div><span class="eyebrow">Admin / Users</span><h1>User management.</h1><p>Manage accounts and access.</p></div><a class="button" href="<?= e(url('admin/user-create.php')) ?>">+ Create account</a></section>
<section class="container section-tight">
    <form class="toolbar" method="get">
        <label class="search-box"><span>⌕</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, UID, college or email" aria-label="Search accounts"></label>
        <label class="sort-box">Sort by<select name="sort" data-auto-submit>
            <?php foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'name' => 'Name', 'uid' => 'UID', 'college' => 'College', 'email' => 'Email'] as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select></label><button class="button button-small" type="submit">Search</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Name / UID</th><th>College</th><th>Contact</th><th>Role</th><th>Event activity</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($users as $account): ?>
        <tr>
            <td><div class="person-cell"><?= render_account_avatar((int)$account['id'], $account['name'], $photoVersions[(int)$account['id']] ?? null) ?><div><strong><?= e($account['name']) ?></strong><small>UID: <?= e(account_uid((int)$account['id'])) ?></small></div></div></td>
            <td><?= e($account['college'] ?: 'Not added yet') ?></td>
            <td><?= e($account['email']) ?><small><?= e($account['phone'] ?: 'No phone added') ?></small></td>
            <td><span class="<?= e(status_class($account['role'])) ?>"><?= e(ucfirst($account['role'])) ?></span></td>
            <td><?= (int)$account['activity_count'] ?></td>
            <td><?= date('d M Y', strtotime($account['created_at'])) ?></td>
            <td><div class="actions"><a href="<?= e(url('admin/user-edit.php?id=' . $account['id'])) ?>">Edit</a>
                <?php if ((int)$account['id'] !== (int)user()['id']): ?>
                    <button class="link-danger" type="button" data-confirm-form="delete-user-<?= (int)$account['id'] ?>">Delete</button>
                    <form id="delete-user-<?= (int)$account['id'] ?>" method="post" action="<?= e(url('admin/user-action.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$account['id'] ?>"><input type="hidden" name="action" value="delete"></form>
                <?php endif; ?>
            </div></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="7" class="table-empty">No accounts found.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<dialog class="confirm-dialog"><form method="dialog"><span class="dialog-icon">!</span><h2>Delete this user?</h2><p>The account, registrations and feedback will be removed. This cannot be undone.</p><div><button class="button button-ghost" value="cancel">Cancel</button><button class="button button-danger" value="confirm">Delete user</button></div></form></dialog>
<?php render_footer(); ?>
