<!doctype html>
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
		<title>Installation</title>
	</head>
	<body style="background-color: #eee;">
<?php require $this['win'] ?>
<?php require $this['mac'] ?>
<?php require $this['lin'] ?>
		<div class="row" style="display: none" id="Win">
			<div class="col">
				<p class="text-danger"><?= $this['warning'] ?></p>
			</div>
		</div>
		<script type="text/javascript">
			let os = document.getElementById(navigator.platform.substring(0,3));
			if (os)
				os.style.display = 'block';
		</script>
	</body>
</html>
