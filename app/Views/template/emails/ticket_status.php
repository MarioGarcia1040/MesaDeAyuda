<p>Ticket <strong>#<?= esc($ticket['id']) ?></strong> Asunto: <?= esc($ticket['subject']) ?></p>
<p><strong>Saludos:</strong> <?= esc($ticket['applicant_name'] ?? 'No disponible') ?></p>
<p><strong>Se registro una actualización del ticket:</strong> </p>
<p><strong>Anterior:</strong><?= esc($oldStatus) ?></p>
<p><strong>Nuevo:</strong><?= esc($ticket['status']) ?></p>
<p><a href="<?= $link ?>">Ver ticket</a></p>