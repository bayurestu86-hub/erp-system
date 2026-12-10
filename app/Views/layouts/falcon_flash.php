<?php
/** Mengubah semua pesan flash menjadi toast Bootstrap. */
$session = session();
$types   = [
    'success'  => 'success',
    'error'    => 'error',
    'danger'   => 'error',
    'warning'  => 'warning',
    'info'     => 'info',
    'primary'  => 'primary',
    'secondary'=> 'secondary',
    'notice'   => 'info',
    'alert'    => 'warning',
];
$messages = [];

foreach ($types as $key => $type) {
    $value = $session->getFlashdata($key);
    if (! $value) {
        continue;
    }

    $values = is_array($value) ? $value : [$value];
    foreach ($values as $message) {
        if (is_string($message) && trim($message) !== '') {
            $messages[] = ['type' => $type, 'message' => trim($message)];
        }
    }
}

$validationErrors = $session->getFlashdata('errors');
if (is_array($validationErrors)) {
    foreach ($validationErrors as $message) {
        if (is_string($message) && trim($message) !== '') {
            $messages[] = ['type' => 'error', 'message' => trim($message)];
        }
    }
}

if ($messages !== []):
?>
<script>
    if (window.ERPToast) {
        window.ERPToast.showMany(<?= json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    }
</script>
<?php endif; ?>
