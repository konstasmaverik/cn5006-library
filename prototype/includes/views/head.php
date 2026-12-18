<?php
/**
 * Document <head>, shared by the public pages and the dashboard.
 *
 * Expected variables: string $pageTitle, optional string $extraHead.
 */
defined('APP_ROOT') || exit;
?>
<!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(__('meta.description')) ?>">
    <meta name="theme-color" content="#0b5c5d">
    <title><?= e($pageTitle) ?> - <?= e(__('app.name')) ?></title>
    <link rel="icon" href="<?= BASE ?>pictures/logo.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <?= $extraHead ?? '' ?>
</head>
