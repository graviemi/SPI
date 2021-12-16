<?php

namespace backup;

?><!doctype html>
<html lang="fr">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="apple-touch-icon" sizes="180x180" href="/public/BackupPC/apple-touch-icon.png?v=2">
		<link rel="icon" type="image/png" sizes="32x32" href="/public/BackupPC/favicon-32x32.png?v=2">
		<link rel="icon" type="image/png" sizes="16x16" href="/public/BackupPC/favicon-16x16.png?v=2">
		<link rel="mask-icon" href="/public/BackupPC/safari-pinned-tab.svg?v=2" color="#5bbad5">
		<link rel="shortcut icon" href="/public/BackupPC/favicon.ico?v=2">
		<link href="/public/styles/bootstrap.min.css" rel="stylesheet">
		<link href="/public/styles/bootstrap-icons.css" rel="stylesheet">
		<link href="/public/styles/login.css" rel="stylesheet">
		<title><?= lang::uf('auth') ?></title>
	</head>
	<body>
		<form id="login-form" method="post" action="/login">
			<h2 class="text-center"><?= lang::uf('auth_title') ?></h2>
			<h2 class="text-center"><?= lang::uf('auth_require') ?></h2>
			<div class="line">
				<label for="login" class="form-label"><?= lang::uf('auth_login') ?></label>
				<input id="login" name="login" type="text" class="form-control" />
			</div>
			<div class="line">
				<label for="password" class="form-label"><?= lang::uf('password') ?></label>
				<input id="password" name="password" type="password" class="form-control" />
			</div>
			<div class="line text-center">
				<button type="submit" class="btn btn-primary" onclick="return authenticate()"><?= lang::uf('connect') ?></button>
			</div>
		</form>
		<script src="/public/scripts/aja.min.js"></script>
		<script src="/public/scripts/login.js"></script>
	</body>
</html>
