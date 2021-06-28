
var BackupPC = (function () {

	// membres privés
	var _status_text = {
		'Status_idle': 'oisif',
		'Status_backup_starting': 'début de la sauvegarde',
		'Status_backup_in_progress': 'sauvegarde en cours',
		'Status_restore_starting': 'début de la restauration',
		'Status_restore_in_progress': 'restauration en cours',
		'Status_link_pending': 'en attente de l\'édition de liens',
		'Status_link_running': 'édition de liens en cours'
	};

	var _reason_text = {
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
		'Disabled_AllBackupsDisabled': 'désactivé'	
	};

	var _type_text = {
		'full': 'complète',
		'incr': 'incrémentielle',
		'partial': 'partielle'
	};

	var _username,
		_backup_id,
		_current_id,
		_timeout,
		_path;
	var _ping_ok = false;
	var _ssh_ok = false;
	var _backuping = false;
	var _backup_num = null;
	var _share = null;
	var _catalog = {};
	var _cart = {};
	var _in_loop = {};
	var _ids = {};

	// méthodes privées
	var _human_size = function(size)
	{
		let i = 0;
		let units = ['octets','Ko','Mo','Go','To','Po'];
		while ((size > 1024) && (i <= 6))
		{
			size >>= 10;
			i++;
		}
		return `${size} ${units[i]}`;
	};

	var _path_to_array = function(path)
	{
		let arr = path.split('/');

		arr.shift();
		arr[1] = decodeURIComponent(arr[1]);

		return arr;
	};

	var _print_in = function(id,html)
	{
		let element = document.getElementById(id);
		element.innerHTML = html;
	};

	var _change_button = function(id, enable)
	{
		let button = document.getElementById(id);
		if (enable)
		{
			button.removeAttribute('disabled');
			button.classList.remove('btn-secondary');
			button.classList.add('btn-primary');
		}
		else
		{
			button.setAttribute('disabled','');
			button.classList.remove('btn-primary');
			button.classList.add('btn-secondary');
		}
	};
		
	var _update_buttons = function()
	{
		console.log(_backuping);
		_change_button('full_save',_ping_ok && _ssh_ok && (! _backuping));
		_change_button('stop_save',_backuping);
	}

	var _loop = function()
	{
//		console.log(_in_loop);
		for (let name in _in_loop)
			_in_loop[name]();
		_timeout = setTimeout(_loop,5000);	
	}

	var _get_backup_base = function(path)
	{
		let elements = path.split('/');
		return {'num' : elements[1] ?? null, 'share' : elements[2] ?? null};	
	};

	// mise à jour de la liste des comptes sauvegardés pour l'utilisateur courant
	var _update_list = function()
	{
		aja()
			.url('/backuppc/list')
			.on('200',function (list) {
				_backup_id = (_current_id === null)?list[0]:_current_id;
				_update_status(_backup_id);
				_update_catalog(_backup_id);
				_update_archives();
				_display_list(list);
			})
			.go();
	}

	var _display_list = function(list)
	{
		var select = document.getElementById('user-backups-list');
		for (backup_id of list)
		{
			let option = document.createElement('option');
			option.value = backup_id;
			option.text = backup_id + ((backup_id === _current_id)?' (courante)':'');
			option.selected = (backup_id === _backup_id);
			select.add(option);
		}
	};
	
	var _check_state = function(status)
	{
		console.log(status);
		if (status === 'Status_idle')
		{
			if (_backuping && (_path === _backup_id))
				_update_catalog(_path);
			_backuping = false;
			if (_in_loop.hasOwnProperty('_update_state'))
				delete(_in_loop['_update_state']);
		}
		else 
		{
			_backuping = (status === 'Status_backup_starting') || (status === 'Status_backup_in_progress');
			if (! _in_loop.hasOwnProperty('_update_state'))
				_in_loop['_update_state'] = _update_state;
		}
		_update_buttons();
	};

	var _update_status = function(backup_id)
	{
		_backup_id = backup_id;
		aja()
			.url('/backuppc/status:'+backup_id)
			.on('200',function (status) {
				console.log(status);
				document.getElementById('host-current-ip').innerHTML = status.current_ip;
				document.getElementById('host-static-ip').innerHTML = status.static_ip;
				document.getElementById('check').innerHTML = (status.check)?'possible':'impossible';
				document.getElementById('backup-status').innerHTML = `${_status_text[status.state]} (${(status.reason.length > 0)?_reason_text[status.reason]:''})`;
				document.getElementById('lastGood').innerHTML = `${(new Date(status.lastGoodBackupTime * 1000)).toLocaleString()} (${_type_text[status.type]})`;
				_check_state(status.state);
			})
			.go();
	};

	var _update_state = function()
	{
		aja()
			.url('/backuppc/state:'+_backup_id)
			.on('200',function (status) {
				document.getElementById('backup-status').innerHTML = `${_status_text[status.state]} (${(status.reason.length > 0)?_reason_text[status.reason]:''})`;
				document.getElementById('lastGood').innerHTML = `${(new Date(status.lastGoodBackupTime * 1000)).toLocaleString()} (${_type_text[status.type]})`;
				_check_state(status.state);
			})
			.go();
	};

	var _update_catalog = function(path)
	{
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
		let can_not_add = (base.num === null)
			|| (base.share === null)
			|| ((Object.keys(_cart).length > 0)
					&& ((base.num !== _backup_num) || (base.share !== _share)));
		if (! can_not_add)
		{
			for (path in _cart)
			{
				if (can_not_add = (path === _path.substring(0,path.length)))
					break;
			}
		}
		var backup_catalog = document.getElementById('backup-catalog');
		backup_catalog.innerHTML = '';
		var root = _path.substring(0,_path.lastIndexOf('/'));
		if (root !== '')
		{
			let child = document.createElement("tr");
			child.innerHTML = `<td><a class="bi-arrow-bar-left" onclick="backuppc.update_catalog('${root}')"> en arrière</a></td><td></td><td></td><td></td>`;
			backup_catalog.appendChild(child);
		}
		for (path in _catalog)
		{
			let data = _catalog[path];
			let child = document.createElement('tr');
			let size = (data.size === null)?'':_human_size(data.size);
			let date = (data.date === null)?'':(new Date(data.date * 1000)).toLocaleString();
			let cart = '';
			if (can_not_add)
				cart = '<button type="button" class="btn btn-secondary btn-sm bi-box-arrow-in-right" disabled></button>';
			else
				cart = `<button type="button" class="btn btn-primary btn-sm bi-box-arrow-in-right" onclick="backuppc.add_to_cart('${path}')"></button>`;
			if (data.is_dir)
				child.innerHTML = `<td><a class="bi-folder2" onclick="backuppc.update_catalog('${path}')"> ${data.label}</a></td><td>${size}</td><td>${date}</td><td>${cart}</td>`;
			else
				child.innerHTML = `<td><p class="bi-file-earmark"> ${data.label}</a></td><td>${size}</td><td>${date}</td><td>${cart}</td>`;
			backup_catalog.appendChild(child);
		}
	};

	var _update_cart = function()
	{
		if (Object.keys(_cart).length === 0)
			document.getElementById('backup-share').innerHTML = '';
		else
			document.getElementById('backup-share').innerHTML = `sauvegarde n°${_backup_num}:${decodeURIComponent(_share)} (${Object.keys(_cart).length} objet(s))`;
		var backup_cart = document.getElementById('backup-cart');
		backup_cart.innerHTML = '';
		for (path in _cart)
		{
			let child = document.createElement('tr');
			child.innerHTML = `
			<td>
				<button type="button" class="btn btn-primary btn-sm bi-box-arrow-left" onclick="backuppc.remove_from_cart('${path}')"></button>
			</td>
			<td>${path.split('/').slice(3).join('/')}</td>
			<td>${_human_size(_cart[path].size)}</td>
			<td>${(new Date(_cart[path].date * 1000)).toLocaleString()}</td>`;
			backup_cart.appendChild(child);
		}
	}

	var _update_archives = function()
	{
		aja()
			.url('/backuppc/list_archives')
			.on('200',function (list) {
				let backup_archives = document.getElementById('backup-archives');
				backup_archives.innerHTML = '';
				for (let id in list)
				{
					let child = document.createElement('tr');
					child.innerHTML = `
					<td><button type="button" class="btn btn-danger btn-sm bi-trash" onclick="backuppc.delete_archive('${id}')"></button></td>
					<td><a class="bi-download link-primary" download="${id}.zip" href="/backuppc/download_archive:${id}"> ${id}.zip</a></td>
					<td>${_human_size(list[id].size)}</td>
					<td>${(new Date(list[id].date * 1000)).toLocaleString()}</td>`;
					backup_archives.appendChild(child);
					if (id in _ids)
						delete(_ids[id]);
				}
				for (let id in _ids)
				{
					let child = document.createElement('tr');
					child.innerHTML = `<td></td><td>création de l'archive '${id}' en cours...</td><td></td><td></td>`;
					backup_archives.appendChild(child);
				}
				if (_in_loop.hasOwnProperty('_update_archives')
					&& (Object.keys(_ids).length === 0))
					delete(_in_loop['_update_archives']);
			})
			.go();
	}

	// constructeur
	function construct(username, backup_id)
	{
		_username = username;
		_current_id = backup_id;
		if (backup_id === null)
		{
			let modal = new bootstrap.Modal(document.getElementById('important-message'));
			_print_in('modal-title','Attention !');
			_print_in('modal-confirm','vu');
			_print_in('modal-body','Aucun certificat permettant d\'identifier votre compte n\'a été présenté. Veuillez-vous reporter à la page \'rapport d\'installation\' pour obtenir les informations nécessaires.');
			modal.show();
		}
		_loop();
		_update_list();
		aja()
			.url('/backuppc/quota')
			.on('200', function (data) {
				document.getElementById('host-quota').innerHTML = `${Math.round(data.quota * 100 / data.authorized)}%`;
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
		_update_status(backup_id);
		_update_catalog(backup_id);
		_update_archives();
	}

	construct.prototype.update_catalog = function(path)
	{
		_update_catalog(path);
	};

	construct.prototype.add_to_cart = function(path)
	{
		let base = _get_backup_base(path);
		if (Object.keys(_cart).length === 0)
		{
			_backup_num = base.num;
			_share = base.share
			_cart[path] = _catalog[path];
			_update_cart();
			_change_button('backup-create-zip',true);
//			_change_button('backup-replace-files',true);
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

	construct.prototype.remove_from_cart = function(path)
	{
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

	construct.prototype.empty_cart = function()
	{
		var update = false;
		for (path in _cart)
		{
			update = update || (path === _path.substring(0,path.length));
			delete _cart[path];
		}
		_change_button('backup-create-zip',false);
//		_change_button('backup-replace-files',false);
		_update_cart();
		if (update)
			_display_catalog();
	};

	construct.prototype.start_backup = function()
	{
		aja()
			.url(`/backuppc/backup:${_backup_id},doFull`)
			.on('200',function (data) {
				_update_state();
			})
			.go();
	};

	construct.prototype.create_zip = function()
	{
		let request = {
			'type' : 'zip',
			'backup_id' : _backup_id,
			'backup_num' : _backup_num,
			'share' : _share,
			'paths' : []
		}
		let prefix_len = _backup_id.length + _backup_num.length + _share.length + 2;
		for (path in _cart)
			request.paths.push(path.substring(prefix_len));
		aja()
			.method('put')
			.url('/backuppc/pack')
			.body(request)
			.on('200',function (data) {
				_ids[data.id] = true;
				_update_archives();
				_in_loop['_update_archives'] = _update_archives;
			})
			.go();
	};

	construct.prototype.delete_archive = function(id)
	{
		aja()
			.url(`/backuppc/delete_archive:${id}`)
			.on('200',function (data) {
				_update_archives();
			})
			.go();
	};

	return construct;
}());
