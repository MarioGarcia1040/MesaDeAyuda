<p>Ticket <strong>#<?= esc($ticket['id']) ?></strong> Asunto: <?= esc($ticket['subject']) ?></p>
<p><strong>Solicitante:</strong> <?= esc($ticket['applicant_name'] ?? 'No disponible') ?></p>
<p><strong>Se asigno el soporte a:</strong> <?= esc($ticket['assigned_name'] ?? 'No disponible') ?></p>
<p><strong>Nuevo estado:</strong> <?= esc($ticket['status']) ?></p>
<p><a href="<?= $link ?>">Ver ticket</a></p>