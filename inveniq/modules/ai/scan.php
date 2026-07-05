<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/ai_engine.php';
require_login();
if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid token'); redirect('modules/ai/'); }
$res = AIEngine::runScan();
flash('success', "AI scan complete — {$res['scanned']} products analysed, {$res['alerts']} alerts created.");
redirect('modules/ai/');
