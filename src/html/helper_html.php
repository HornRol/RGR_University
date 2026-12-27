<?php

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function message_out(array $messages, ?string $field = null): void {
    foreach ($messages as $msg) {
        if (($msg['field'] ?? null) !== $field) {
            continue;
        }
        $class = $msg['type'] === 'success' ? 'success' : 'error';
        echo '<div class="message ' . $class . '">'
            . h($msg['text']) . '</div>';
    }
}

function render_options(array $options): string {
    if (isset($options['empty'])) {
        return '<option value="" disabled>' . h($options['empty']) . '</option>';
    }

    $html = '';

    foreach ($options['items'] as $id => $name) {
        $selected = (string)$id === $options['selected'] ? ' selected' : '';
        $html .= '<option value="' . h((string)$id) . '"' . $selected . '>'
            . h((string)$name) . '</option>' . "\n";
    }

    return $html;
}
