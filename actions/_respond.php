<?php
/** Helper phản hồi cho các action: JSON nếu gọi bằng AJAX, ngược lại flash + redirect. */
function respond(bool $ok, string $message, string $redirectTo = '', array $extra = []): void
{
    if (is_ajax()) {
        json_response(array_merge(['ok' => $ok, 'message' => $message], $extra));
    }
    if ($message !== '') flash($ok ? 'success' : 'danger', $message);
    if ($redirectTo !== '') redirect($redirectTo);
    redirect_back('index.php');
}
