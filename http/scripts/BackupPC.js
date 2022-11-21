String.prototype.escapeHTML = function() {
	return this.replace(/&/g, "&amp;")
		.replace('<','&lt;')
		.replace('>','&gt;')
		.replace('"','&quot;')
		.replace('\'','&#039;');
};

var BackupPC = (function () {

	// membres privés
	var _text = {
		'fr_FR': {
			'no_cert': 'Aucun certificat permettant d\'identifier votre compte n\'a été présenté. Veuillez cliquer sur le bouton \'instruction d\'installation\' pour obtenir les informations nécessaires.',
			'lost_con': 'Connexion perdue. Recharger la page ?',
			'Status_idle': 'oisif',
			'Status_backup_starting': 'début de la sauvegarde',
			'Status_backup_in_progress': 'sauvegarde en cours',
			'Status_restore_starting': 'début de la restauration',
			'Status_restore_in_progress': 'restauration en cours',
			'Status_link_pending': 'en attente de l\'édition de liens',
			'Status_link_running': 'édition de liens en cours',
			'Reason_backup_done': 'sauvegarde terminée',
			'Reason_restore_done': 'restauration terminée',
			'Reason_archive_done': 'archivage terminé',
			'Reason_nothing_to_do': 'rien à faire',
			'Reason_backup_failed': 'la sauvegarde a échoué',
			'Reason_restore_failed': 'la restauration a échoué',
			'Reason_archive_failed': 'l\'archivage a échoué',
			'Reason_no_ping': 'pas de ping',
			'Reason_backup_canceled_by_user': 'sauvegarde annulée par l\'utilisateur',
			'Reason_restore_canceled_by_user': 'restauration annulée par l\'utilisateur',
			'Reason_archive_canceled_by_user': 'archivage annulé par l\'utilisateur',
			'Disabled_OnlyManualBackups': 'auto désactivé',  
			'Disabled_AllBackupsDisabled': 'désactivé',
			'full': 'complète',
			'incr': 'incrémentielle',
			'partial': 'partielle',
			'ping_nok': 'aucune',
			'ping_ok': 'reçue',
			'con_success': 'réussie',
			'con_failed': 'a échouée',
			'back': 'en arrière',
			'uid' : 'id utilisateur',
			'size' : 'taille',
			'max' : 'maximum',
			'last-reminder' : 'dernière notification envoyée',
			'aid' : 'compte',
			'login' : 'identifiant',
			'static-ip' : 'IP statique',
			'dyn-ip' : 'IP dynamique',
			'backup-state' : 'état',
			'backup-date' : 'dernière sauvegarde',
			'backup-fails' : 'nombre d\'échecs',
			'backup-reason' : 'raison',
			'add-to-cart' : 'ajouter au panier de récupération',
			'dump-to-trash' : 'jeter à la poubelle',
			'dump-all-to-trash' : 'jeter toutes les versions à la poubelle',
			'backup-location' : 'emplacement de sauvegarde',
			'path-in-cart' : 'Impossible : un élément enfant est dans le panier de récupération.',
			'confirm' : 'Êtes-vous certain ?'
		},
		'en_US': {
			'no_cert': 'No certificate have been recieved to identify your account. Please clic on the \'installation instructions\' button to obtain necessary informations.',
			'lost_con': 'Connection lost. Reload page ?',
			'Status_idle': 'idle',
			'Status_backup_starting': 'backup starting',
			'Status_backup_in_progress': 'backup in progress',
			'Status_restore_starting': 'restore starting',
			'Status_restore_in_progress': 'restore in progress',
			'Status_link_pending': 'link pending',
			'Status_link_running': 'link running',
			'Reason_backup_done': 'backup done',
			'Reason_restore_done': 'restore done',
			'Reason_archive_done': 'archive done',
			'Reason_nothing_to_do': 'nothing to do',
			'Reason_backup_failed': 'backup failed',
			'Reason_restore_failed': 'restore failed',
			'Reason_archive_failed': 'archive failed',
			'Reason_no_ping': 'no ping',
			'Reason_backup_canceled_by_user': 'backup canceled by user',
			'Reason_restore_canceled_by_user': 'restore canceled by user',
			'Reason_archive_canceled_by_user': 'archive canceled by user',
			'Disabled_OnlyManualBackups': 'auto disabled',  
			'Disabled_AllBackupsDisabled': 'backups disabled',
			'full': 'full',
			'incr': 'incremental',
			'partial': 'partial',
			'ping_nok': 'none',
			'ping_ok': 'recieved',
			'con_success': 'successful',
			'con_failed': 'failed',
			'back': 'back',
			'uid' : 'user id',
			'size' : 'size',
			'max' : 'maximum',
			'last-reminder' : 'last sent warning',
			'aid' : 'account',
			'login' : 'login',
			'static-ip' : 'static IP',
			'dyn-ip' : 'dynamic IP',
			'backup-state' : 'state',
			'backup-date' : 'last backup',
			'backup-fails' : 'fails count',
			'backup-reason' : 'reason',
			'add-to-cart' : 'add to restoration cart',
			'dump-to-trash' : 'dump to trash bin',
			'dump-all-to-trash' : 'dump all versions to trash bin',
			'backup-location' : 'backup location',
			'path-in-cart' : 'Impossible : a child element is in the recovering cart.',
			'confirm' : 'Are you sure ?'
		}	
	};

	var _backup_id,
		_path,
		_status_ws;
	var	_language = 'en_US';
	var _can_save = false;
	var _backup = false;
	var _manual_backup = false;
	var _idle = false;
	var _backup_num = null;
	var _share = null;
	var _catalog = {};
	var _cart = {};
	var _trash = {};

	// méthodes privées
	var _ = function(text)
	{
		if (_language in _text)
			return (text in _text[_language])?_text[_language][text]:text;
		return (text in _text.en_US)?_text.en_US[text]:text;
	}

	var _human_size = function(size)
	{
		if (size === null)
			return '?';
		let i = 0;
		let units = {
			'fr_FR': ['octets','Ko','Mo','Go','To','Po'],
			'en_US': ['bytes','Kb','Mb','Gb','Tb','Pb']
		};
		while ((size > 1024) && (i <= 6))
		{
			size = Math.floor(size / 1024);
			i++;
		}
		return `${size} ${units[_language][i]}`;
	};

	var _local_date = function(date)
	{
		return (date === null)?'':(new Date(date * 1000)).toLocaleString()
	}

	var _path_to_array = function(path)
	{
		let arr = path.split('/');

		arr.shift();
		arr[1] = decodeURIComponent(arr[1]);

		return arr;
	}

	var _print_in = function(id,html)
	{
		let element = document.getElementById(id);
		element.innerHTML = html;
	}

	var _print_text_in = function(id,text)
	{
		document.getElementById(id).innerText = text;
	}

	var _change_button = function(id, enable)
	{
		let button = document.getElementById(id);
		if (enable)
			button.removeAttribute('disabled');
		else
			button.setAttribute('disabled','');
	}

	var _blink = function(id)
	{
		let button = document.getElementById(id);
		button.setAttribute('disabled','');
		button.classList.add('working');
	}

	var _unblink = function(id)
	{
		let button = document.getElementById(id);
		button.removeAttribute('disabled');
		button.classList.remove('working');
	}

	var _log = function(data)
	{}

	var _is_child_path_of = function(root, path)
	{
//		console.log(`racine: ${root}, chemin: ${path}`);
		let first = root.indexOf('/');
		if ((first !== -1) && (root.charAt(first + 1) === '*')) // chemin toutes versions
		{
			let prefix = root.substring(0,first + 1);
			let suffix = root.substring(root.indexOf('/',first + 1));
			let start = path.indexOf('/',path.indexOf('/') + 1);
/*			console.log(`étendu - prefix : ${prefix}, suffix: ${suffix}, début: ${start}`);
			console.log(`suffix substr : ${path.substring(start)}`);
			console.log(`suffix substr : ${path.substring(start,start + suffix.length + 1)}`);*/
			return (path.substring(0,prefix.length) === prefix)
				&& ((path.substring(start) === suffix)
				|| (path.substring(start,start + suffix.length + 1) === suffix + '/'));
		}
		// cas général
		return path.substring(0,root.length + 1) === root + '/';
	}

	var _is_trashed = function(path)
	{
		if (path in _trash)
			return true;
		for (root in _trash)
		{
			if (_is_child_path_of(root,path))
				return true;
		}
	}

	var _get_backup_base = function(path)
	{
		let elements = path.split('/');
		return {
			'backup_id': elements[0],
			'num': elements[1] ?? '',
			'share': elements[2] ?? '',
			'path': elements.slice(3).join('/')
		};	
	};

	var _update_host = function()
	{
		if (_backup_id === null)
			return ;
		_status_ws.send(JSON.stringify({
			'command':'host',
			'value':_backup_id
		}));
	}

	var _display_host = function(data)
	{
		_can_save = data.can_save;
		_print_text_in('host-current-ip',data.backup_ip);
		_print_text_in('status-ip',data.backup_ip);
		_print_text_in('host-static-ip',data.static_ip);
		_print_text_in('host-user',data.user);
		_print_text_in('can_save',(data.can_save)?'possible':'impossible');			
		_print_text_in('certificate-cn',data.cert_cn);			
		_print_text_in('status-ping',(data.ping)?_('ping_ok'):_('ping_nok'));			
		_print_text_in('status-tcp',(data.tcp)?_('con_success'):_('con_failed'));			
		_print_text_in('status-ssh',(data.ssh)?_('con_success'):_('con_failed'));			
		_print_text_in('status-rsync',data.rsync);			
		_update_status();
	}

	var _update_status = function()
	{
		if (_backup_id === null)
			return ;
		_status_ws.send(JSON.stringify({
			'command':'status',
			'value':_backup_id
		}));
	};

	var _display_status = function(data)
	{
		_idle = (data.state === 'Status_idle');
		if (_idle)
		{
			_change_button('full_save',_can_save && (! _manual_backup));
			if ((_backup) && (_path === _backup_id))
			{
				_update_catalog(_path);
				_backup = false;
			}
//			_change_button('stop_save',false);
		}
		else
		{
			_backup = ((data.state === 'Status_backup_starting') || (data.state === 'Status_backup_in_progress'));
			_change_button('full_save',false);
//			_change_button('stop_save',true);
		}
		_print_text_in('backup-status',`${_(data.state)}`);
		_print_text_in('backup-reason',`${(data.reason.length > 0)?_(data.reason):''}`);
		_print_text_in('backup-dead-count',data.deadCnt);
		_print_text_in('lastGood',(data.lastGoodBackupTime === null)?'aucune':`${_local_date(data.lastGoodBackupTime)} (${_(data.type)})`);
		_print_text_in('user-quota',`${Math.round(data.quota * 10000 / data.authorized) / 100}%`);
	};

	var _update_catalog = function(path)
	{
		if (path === null)
			return ;
		_path = path;
		aja()
			.method('put')
			.url('/backuppc/catalog')
			.body({'path':_path})
			.on('200',function (catalog) {
				_catalog = catalog;
				_display_catalog()
			})
			.go();
	};

	var _display_catalog = function()
	{
		let base = _get_backup_base(_path);
		let can_delete = (base.num === '') || (base.share === '');
		let can_not_add = (base.num === '')
			|| (base.share === '')
			|| ((Object.keys(_cart).length > 0)
					&& ((base.num !== _backup_num) || (base.share !== _share)));
		let can_not_trash_all = (base.num === '');
		let cwd_trashed = _is_trashed(_path);
		if (! can_not_add)
		{
			for (path in _cart)
			{
				if (can_not_add = (path === _path.substring(0,path.length)))
					break;
			}
		}
		_print_text_in('cwd',(base.num === '')?'':`n°${base.num}${decodeURIComponent(base.share)}/${base.path}`);
		var backup_catalog = document.getElementById('backup-catalog');
		backup_catalog.innerHTML = '';
		let lio = 0;
		document.getElementById('parent-directory').dataset.path =
			((lio = _path.lastIndexOf('/')) === -1)?_path:_path.substring(0,lio);
		for (path in _catalog)
		{
			let trashed = cwd_trashed || _is_trashed(path);
			let data = _catalog[path];
			let child = document.createElement('tr');
			child.dataset.path = path;
			child.innerHTML = `<td class="catalog-command">
				<button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.add_all_to_trash(this)" title="${_('dump-all-to-trash')}"${(can_not_trash_all || trashed)?' disabled':''}><sup>*</sup></button>
				<button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.add_to_trash(this)" title="${_('dump-to-trash')}"${(trashed)?' disabled':''}></button>
				<button type="button" class="btn btn-primary btn-sm bi-cart-plus" onclick="backuppc.add_to_cart(this)" title="${_('add-to-cart')}"${(can_not_add || trashed)?' disabled':''}></button>
			</td>
			<td class="catalog-name"><a class="${(data.is_dir)?'bi-folder2':'bi-file-earmark'}${(trashed)?' text-secondary text-decoration-line-through':''}" onclick="${(data.is_dir)?'backuppc.update_catalog':'backuppc.download_file'}(this)"> ${data.label.escapeHTML()}</a></td>
			<td class="catalog-size">${(data.is_dir)?'':_human_size(data.size)}</td>
			<td class="catalog-date">${_local_date(data.date)}</td>`;
			backup_catalog.appendChild(child);
		}
	};

	var _update_cart = function()
	{
		if (Object.keys(_cart).length === 0)
			_print_text_in('backup-share','');
		else
			_print_text_in('backup-share',`${_('backup-location')} : n°${_backup_num}:${decodeURIComponent(_share)}`);
		var backup_cart = document.getElementById('backup-cart');
		backup_cart.innerHTML = '';
		for (path in _cart)
		{
			let child = document.createElement('tr');
			child.dataset.path = path;
			child.innerHTML = `
			<td class="one-button"><button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" onclick="backuppc.remove_from_cart(this)"></button></td>
			<td class="catalog-name">${path.split('/').slice(3).join('/')}</td>
			<td class="catalog-size">${_human_size(_cart[path].size)}</td>
			<td class="catalog-date">${(new Date(_cart[path].date * 1000)).toLocaleString()}</td>`;
			backup_cart.appendChild(child);
		}
		document.getElementById('cart-count').innerText = Object.keys(_cart).length;
		_change_button('backup-create-zip',Object.keys(_cart).length > 0);
//		_change_button('backup-replace-files',Object.keys(_cart).length > 0);
	}

	var _empty_cart = function()
	{
		var update = false;
		for (path in _cart)
		{
			update = update || (path === _path.substring(0,path.length));
			delete _cart[path];
		}
		_update_cart();
		if (update)
			_display_catalog();
	};

	var _update_trash = function()
	{
		var queue = document.getElementById('backup-delete-queue');
		queue.innerHTML = '';
		for (path in _trash)
		{
			let base = _get_backup_base(path);
			let child = document.createElement('tr');
			child.dataset.path = path;
			child.innerHTML = `
			<td><button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" onclick="backuppc.remove_from_trash(this)"></button></td>
			<td class="backup-number">n°${base.num}</td>
			<td class="catalog-name">${decodeURIComponent(base.share)}</td>
			<td class="catalog-name">${base.path}</td>`;
			queue.appendChild(child);
		}
		document.getElementById('trash-count').innerText = Object.keys(_trash).length;
		_change_button('empty-trash',Object.keys(_trash).length > 0);
	}

	var _update_archives = function()
	{
		aja()
			.url('/backuppc/list_archives')
			.on('200',function (list) {
				let backup_archives = document.getElementById('backup-archives');
				backup_archives.innerHTML = '';
				for (let name in list)
				{
					let child = document.createElement('tr');
					child.dataset.name = name;
					child.innerHTML = `
					<td><button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.delete_archive('${name}')"></button></td>
					<td><a class="link-primary" download="${name}" href="/backuppc/download_archive:${name}"> ${name}</a></td>
					<td>${_human_size(list[name].size)}</td>
					<td>${(new Date(list[name].date * 1000)).toLocaleString()}</td>`;
					backup_archives.appendChild(child);
				}
			})
			.go();
	}

	var _update_config = function()
	{
		aja()
			.method('get')
			.url(`/backuppc/read_configuration:${_backup_id}`)
			.body({'path':_path})
			.on('200',function (config) {
				document.getElementById('saved-paths').value = config.saved;
				document.getElementById('excluded-paths').value = config.excluded;
			})
			.go();
	};

	// constructeur
	function construct(certificate_cn,language)
	{
/*		window.addEventListener('resize',this.update_list_size);
		document.getElementById('restore-tab').addEventListener('shown.bs.tab',this.update_list_size);
		document.getElementById('catalog-tab').addEventListener('shown.bs.tab',this.update_list_size);*/
		_language = language;
		if (certificate_cn === null)
			window.alert(_('no_cert'));
		_status_ws = new (BackupPCWebSocket())('/websocket/status');
		_status_ws.onopen = function (event) {
			_update_host();
		}
		_status_ws.onmessage = function (event) {
			let obj = JSON.parse(event.data);
			if (obj.name === 'unauthorized')
				location.reload();
			else if (obj.name === 'log')
				console.log(obj.data);
			else if (obj.name === 'error')
				console.log(`erreur : ${obj.data}`);
			else if (obj.name === 'message')
				window.alert(obj.data);
			else if (obj.name === 'next_wakeup')
				_print_text_in('next-wakeup',(new Date(obj.data * 1000)).toLocaleString());
			else if (obj.name === 'host')
				_display_host(obj.data);
			else if (obj.name === 'status')
				_display_status(obj.data);
			else
				console.log(obj);
		}
		_status_ws.onclose = function (event) {
			if (window.confirm(_('lost_con')))
				location.reload();
		}
		aja()
			.url('/backuppc/list')
			.on('200',function (list) {
				if (list.length === 0)
					return ;
				_backup_id = certificate_cn ?? list[0];
				var select = document.getElementById('user-backups-list');
				for (backup_id of list)
				{
					let option = document.createElement('option');
					option.value = backup_id;
					option.text = backup_id + ((backup_id === certificate_cn)?' (courante)':'');
					option.selected = (backup_id === _backup_id);
					select.add(option);
				}
				_update_catalog(_backup_id);
				_update_archives();
				_update_config(_backup_id);
				_status_ws.connect();
			})
			.go();
	}

	// méthodes publiques

	// déconnecte l'utilisateur
	construct.prototype.logout = function()
	{
		aja()
			.url('/logout')
			.on('200', function (data) {
				location.reload();
			})
			.go();
	}

	// met à jour les données lorsque l'identifiant de sauvegarde choisi change
	construct.prototype.update_all = function(backup_id)
	{
		_backup_id = backup_id;
		_update_host();
		_update_catalog(backup_id);
		_update_archives();
		_update_config();
	}

/*
	// mise à jour de la taille du div du catalogue -> problème réglé via CSS flex
	construct.prototype.update_list_size = function()
	{
		let catalog_list = document.getElementById('backup-catalog-file-list');
		console.log(`resize:${catalog_list.offsetTop}`);
		if (catalog_list.offsetTop > 0)
			catalog_list.style.height = `${window.innerHeight - catalog_list.offsetTop - 2}px`;		
	};*/

	/* mise à jour du catalogue des fichiers du nouveau chemin contenu dans l'attribut
	   dataset.path de la ligne de tableau (tr) de l'élément HTML passé en paramètre.*/
	construct.prototype.update_catalog = function(obj)
	{
		_update_catalog(obj.parentElement.parentElement.dataset.path);
	};

	/* mise à jour du catalogue des fichiers du nouveau chemin contenu dans l'attribut
	   dataset.path de l'élément HTML passé en paramètre.*/	
	construct.prototype.update_catalog_from_this = function(obj)
	{
		_update_catalog(obj.dataset.path);
	};

	construct.prototype.go_to_path = function(path)
	{
		_update_catalog(path);
	};

	/* ajout d'un chemin au panier de récupération
	   les chemin doivent tous provenir de la même sauvegarde (même numéro)
	   et du même partage (prérequi backuppc).
	   Si un chemin provenant d'une autre sauvegarde est ajouté le panier est vidé avant.*/
	construct.prototype.add_to_cart = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		let base = _get_backup_base(path);
		if (Object.keys(_cart).length === 0)
		{
			_backup_num = base.num;
			_share = base.share
			_cart[path] = _catalog[path];
			_update_cart();
		}
		else if ((! (path in _cart))
			&& (base.num === _backup_num)
			&& (base.share === _share))
		{
			for (p in _cart)
			{
				if (path === p.substring(0,path.length))
					delete _cart[p];
			}
			_cart[path] = _catalog[path];
			_update_cart();
		}
	};

	/* enlever un chemin du panier de récupération */ 
	construct.prototype.remove_from_cart = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		if (path in _cart)
		{
			delete _cart[path];
			_update_cart();
			if ((path === _path.substring(0,path.length))
				|| (Object.keys(_cart).length === 0))
				_display_catalog();
			if (Object.keys(_cart).length === 0)
			{
				_change_button('backup-create-zip',false);
//				_change_button('backup-replace-files',false);
			}
		}
	};

	/* vider le panier de récupération */
	construct.prototype.empty_cart = function()
	{
		_empty_cart();
	};

	/* créer sur le serveur une archive zip téléchargeable des fichiers dans le panier
	   de récupération */
	construct.prototype.create_zip = function()
	{
		var request = {
			'backup_id' : _backup_id,
			'backup_num' : _backup_num,
			'share' : _share,
			'paths' : []
		}
		let prefix_len = _backup_id.length + _backup_num.length + _share.length + 2;
		for (path in _cart)
			request.paths.push(path.substring(prefix_len));
		let ws = new (BackupPCWebSocket())(`/websocket/zipCreate`);
		ws.onopen = function () {
			_blink('backup-create-zip');
			this.send(JSON.stringify(request));
		}
		ws.onclose = function () {
			_unblink('backup-create-zip');
			_update_archives();
			_empty_cart();
		}
		ws.onmessage = function (event) {
			let obj = JSON.parse(event.data);
			if (obj.name === 'log')
				console.log(obj.data);
		}
		ws.connect();
	};

	/* suppression d'une archive zip sur le serveur */
	construct.prototype.delete_archive = function(name)
	{
		aja()
			.url(`/backuppc/delete_archive:${name}`)
			.on('200',function (data) {
				_update_archives();
			})
			.go();
	};

	/* démarrer une sauvegarde manuelle */
	construct.prototype.start_backup = function()
	{
		var error = '';
//		_update_status();
		if (! _idle)
			return false;
		let ws = new (BackupPCWebSocket())(`/websocket/dump:${_backup_id}`);
		ws.onopen = function () {
			_manual_backup = true;
			_blink('full_save');
//			_change_button('stop_save',true);
		}
		ws.onclose = function () {
			_unblink('full_save');
			_change_button('full_save',true);
//			_change_button('stop_save',false);
			_update_status();
			if (_path === _backup_id)
				_update_catalog(_path);			
			_manual_backup = false;
		}
		ws.onmessage = function (event) {
			let obj = JSON.parse(event.data);
			if (obj.name === 'log')
				console.log(obj.data);
			else if (obj.name === 'message')
				window.alert(obj.data);
		}
		ws.connect();
	};

	construct.prototype.add_to_trash = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		for (p in _cart)
		{
			if (_is_child_path_of(path,p))
			{
				window.alert(_('path-in-cart'));
				return;
			}
		}
		_trash[path] = 0;
		obj.parentElement.querySelectorAll('button').forEach(
			function(node, index) {
				node.setAttribute('disabled','');
			}
		);
		obj.parentElement.parentElement.querySelector('.catalog-name').firstChild.classList.add('text-secondary','text-decoration-line-through');
		_update_trash();
	};

	construct.prototype.add_all_to_trash = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		let parts = path.split('/');
		parts[1] = '*';
		let wild_path = parts.join('/');
		for (p in _cart)
		{
			if (_is_child_path_of(wild_path,p))
			{
				window.alert(_('path-in-cart'));
				return;
			}
		}
		for (p in _trash)
		{
			if (_is_child_path_of(wild_path,p))
				delete _trash[p];
		}
		_trash[wild_path] = 0;
		obj.parentElement.querySelectorAll('button').forEach(
			function(node, index) {
				node.setAttribute('disabled','');
			}
		);
		obj.parentElement.parentElement.querySelector('.catalog-name').firstChild.classList.add('text-secondary','text-decoration-line-through');
		_update_trash();
	};

	construct.prototype.remove_from_trash = function(obj)
	{
		let path = obj.parentElement.parentElement.dataset.path;
		if (path in _trash)
		{
			delete _trash[path];
			_update_trash();
			if ((path === _path.substring(0,path.length))
				|| (Object.keys(_trash).length === 0))
				_display_catalog();
		}
	};

	construct.prototype.empty_trash = function()
	{
		if (! window.confirm(_('confirm')))
			return false;
		var paths = [];
		for (path in _trash)
			paths.push(path);
		let ws = new (BackupPCWebSocket())(`/websocket/trash`);
		ws.onopen = function () {
			_blink('empty-trash');
			this.send(JSON.stringify(paths));
		}
		ws.onclose = function () {
			_unblink('empty-trash');
			_trash = [];
			_update_trash();
			_update_status();
			_update_catalog(_path);
		}
		ws.onmessage = function (event) {
//			console.log(event.data);
			let obj = JSON.parse(event.data);
			if (obj.name === 'log')
				console.log(obj.data);
		}
		ws.connect();
	}

	// obsolète avec l'ajout de la corbeille
/*	construct.prototype.delete_backup = function(obj)
	{
		// ********** et si la cible est dans le panier ?
		let path = obj.parentElement.parentElement.dataset.path;
		if (! window.confirm('êtes-vous certain ?'))
			return false;
		let ws = new (BackupPCWebSocket())(`/websocket/delete:${btoa(path)}`);
		ws.onopen = function () {
//			document.getElementById('just-wait').classList.add('waiting');
		}
		ws.onclose = function () {
//			document.getElementById('just-wait').classList.remove('waiting');
			_update_catalog(_path);
			_update_status();
		}
		ws.connect();
	};*/

	construct.prototype.download_file = function(obj)
	{
		window.open(`/backuppc/download:${encodeURI(obj.parentElement.parentElement.dataset.path)}`);
	}

	construct.prototype.write_config = function()
	{
		aja()
			.method('put')
			.url(`/backuppc/write_configuration:${_backup_id}`)
			.body({
				'saved':document.getElementById('saved-paths').value,
				'excluded':document.getElementById('excluded-paths').value
			})
			.on('200',function (obj) {
				window.alert(obj.message);
			})
			.go();		
	}

	construct.prototype.check_backup = function()
	{
		_blink('check-backup');
		aja()
			.method('get')
			.url('/backuppc/check-backup')
			.on('200',function (data) {
				let _head = document.getElementById('admin-console-head');
				_head.innerHTML = '';
				let _body = document.getElementById('admin-console-head');
				_body.innerHTML = '';
				let child = document.createElement('tr');
				child.innerHTML = `<th>${_('aid')}</th>
				<th>${_('backup-state')}</th>
				<th>${_('backup-reason')}</th>
				<th>${_('backup-date')}</th>
				<th>${_('backup-fails')}</th>`;
				_head.appendChild(child);
				for (aid in data)
				{
					let child = document.createElement('tr');
					child.innerHTML = `<td>${aid}</td>
					<td>${_(data[aid]['state'])}</td>
					<td>${_(data[aid]['reason'])}</td>
					<td>${_local_date(data[aid]['lastGoodBackupTime'] ?? 0)}</td>
					<td>${data[aid]['deadCnt']}</td>`;
					_body.appendChild(child);
				}
				_unblink('check-backup');
			})
			.go();		
	}
/*"cotten_osug15243.u-ga.fr" => {
	"reason" => "Reason_backup_failed",
	"error" => "No files dumped for share /Users/cotten/Documents",
	"userReq" => undef,
	"type" => "full",
	"aliveCnt" => 3,
	"errorTime" => 1664786707,
	"deadCnt" => 0,
	"startTime" => 1664786701,
	"state" => "Status_idle",
	"endTime" => 1664786707,
	"activeJob" => 0,
	"lastGoodBackupTime" => 1651052802}*/

	construct.prototype.check_access = function()
	{
		_blink('check-access');
		aja()
			.method('get')
			.url('/backuppc/check-access')
			.on('200',function (data) {
				let _head = document.getElementById('admin-console-head');
				_head.innerHTML = '';
				let _body = document.getElementById('admin-console-head');
				_body.innerHTML = '';
				let child = document.createElement('tr');
				child.innerHTML = `<th>${_('aid')}</th>
				<th>${_('login')}</th>
				<th>${_('static-ip')}</th>
				<th>${_('dyn-ip')}</th>
				<th>ping</th>
				<th>TCP port 22</th>
				<th>SSH</th>
				<th>Rsync</th>`;
				_head.appendChild(child);
				for (let index = 0; index < data.length; index++)
				{
					let child = document.createElement('tr');
					child.innerHTML = `<td>${data[index]['id']}</td>
					<td>${data[index]['ssh-user']}</td>
					<td>${data[index]['static-ip']}</td>
					<td>${data[index]['dynamic-ip']}</td>
					<td>${(data[index]['ping'])?_('ping_ok'):_('ping_nok')}</td>
					<td>${(data[index]['tcp22'])?_('con_success'):_('con_failed')}</td>
					<td>${(data[index]['ssh'])?_('con_success'):_('con_failed')}</td>
					<td>${data[index]['rsync']}</td>`;
					_body.appendChild(child);
				}
				_unblink('check-access');
			})
			.go();		
	}

	construct.prototype.check_quota = function()
	{
		_blink('check-quota');
		aja()
			.method('get')
			.url('/backuppc/check-quota')
			.on('200',function (data) {
				let _head = document.getElementById('admin-console-head');
				_head.innerHTML = '';
				let _body = document.getElementById('admin-console-head');
				_body.innerHTML = '';
				let child = document.createElement('tr');
				child.innerHTML = `<th>${_('uid')}</th>
				<th>${_('size')}</th>
				<th>${_('max')}</th>
				<th>${_('last-reminder')}</th>`;
				_head.appendChild(child);
				for (uid in data)
				{
					let child = document.createElement('tr');
					child.innerHTML = `<td>${uid}</td>
					<td>${_human_size(data[uid][0])}</td>
					<td>${_human_size(data[uid][2] ?? 0)}</td>
					<td>${(data[uid][1] == 0)?'-':_local_date(data[uid][1])}</td>`;
					_body.appendChild(child);
				}
				_unblink('check-quota');
			})
			.go();		
	}

	return construct;
}());