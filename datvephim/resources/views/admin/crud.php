<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CRUD <?= htmlspecialchars($resource, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        table, th, td { border: 1px solid #ccc; border-collapse: collapse; padding: 6px; }
        input { width: 180px; }
    </style>
</head>
<body>
    <p><a href="<?= htmlspecialchars(url('/admin'), ENT_QUOTES, 'UTF-8') ?>">Back dashboard</a></p>
    <h2>Resource: <?= htmlspecialchars($resource, ENT_QUOTES, 'UTF-8') ?></h2>

    <h3>Create</h3>
    <form method="post" action="<?= htmlspecialchars(url('/admin/' . $resource), ENT_QUOTES, 'UTF-8') ?>">
        <p>Nhap theo format: <code>field=value</code>, moi dong 1 cap</p>
        <textarea name="_raw_payload" rows="8" cols="70"></textarea><br><br>
        <button type="submit">Create</button>
    </form>

    <h3>Rows</h3>
    <?php if (empty($rows)): ?>
        <p>No data.</p>
    <?php else: ?>
        <?php $columns = array_keys($rows[0]); ?>
        <table>
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= htmlspecialchars((string) $column, ENT_QUOTES, 'UTF-8') ?></th>
                    <?php endforeach; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <td><?= htmlspecialchars((string) ($row[$column] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endforeach; ?>
                    <td>
                        <form method="post" action="<?= htmlspecialchars(url('/admin/' . $resource . '/' . (int) $row['id']), ENT_QUOTES, 'UTF-8') ?>" style="display:inline-block;">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
                <tr>
                    <td colspan="<?= count($columns) + 1 ?>">
                        <form method="post" action="<?= htmlspecialchars(url('/admin/' . $resource . '/' . (int) $row['id']), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="_method" value="PUT">
                            <input type="text" name="_raw_payload" value="<?php
                                $pairs = [];
                                foreach ($row as $k => $v) {
                                    if ($k === 'id') {
                                        continue;
                                    }
                                    $pairs[] = $k . '=' . (string) $v;
                                }
                                echo htmlspecialchars(implode(';', $pairs), ENT_QUOTES, 'UTF-8');
                            ?>">
                            <button type="submit">Quick Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
