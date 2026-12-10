<?php

/**
 * Reusable Sub-Navigation for Komunikasi & Layanan Bantuan
 *
 * @var string $activeSub 'inbox'|'whatsapp'|'newsletter'|'email'
 */
$activeSub = $activeSub ?? 'inbox';
?>

<div class="card border-0 radius-12 shadow-none border bg-base mb-24 p-12">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav nav-pills gap-2 flex-wrap mb-0">
            <li class="nav-item">
                <a class="nav-link radius-8 px-14 py-8 text-xs fw-semibold d-flex align-items-center gap-2 <?= $activeSub === 'inbox' ? 'active bg-primary-600 text-white' : 'text-primary-light hover-bg-neutral-100' ?>" href="<?= site_url('dashboard/komunikasi/pesan-masuk') ?>">
                    <iconify-icon icon="solar:inbox-outline" class="text-base"></iconify-icon>
                    <span>Pesan Masuk (Inbox)</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link radius-8 px-14 py-8 text-xs fw-semibold d-flex align-items-center gap-2 <?= $activeSub === 'whatsapp' ? 'active bg-primary-600 text-white' : 'text-primary-light hover-bg-neutral-100' ?>" href="<?= site_url('dashboard/komunikasi/whatsapp-widget') ?>">
                    <iconify-icon icon="solar:phone-calling-rounded-outline" class="text-base"></iconify-icon>
                    <span>WhatsApp Helpdesk</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link radius-8 px-14 py-8 text-xs fw-semibold d-flex align-items-center gap-2 <?= $activeSub === 'newsletter' ? 'active bg-primary-600 text-white' : 'text-primary-light hover-bg-neutral-100' ?>" href="<?= site_url('dashboard/komunikasi/newsletter') ?>">
                    <iconify-icon icon="solar:letter-unread-outline" class="text-base"></iconify-icon>
                    <span>Newsletter</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link radius-8 px-14 py-8 text-xs fw-semibold d-flex align-items-center gap-2 <?= $activeSub === 'email' ? 'active bg-primary-600 text-white' : 'text-primary-light hover-bg-neutral-100' ?>" href="<?= site_url('dashboard/komunikasi/email') ?>">
                    <iconify-icon icon="solar:mailbox-outline" class="text-base"></iconify-icon>
                    <span>Siaran Email</span>
                </a>
            </li>
        </ul>
    </div>
</div>