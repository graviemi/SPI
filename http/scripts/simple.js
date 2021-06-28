
var backuppc = {
	status_text : {
		"Status_idle": "inactif",
		"Status_backup_starting": "début de la sauvegarde",
		"Status_backup_in_progress": "sauvegarde en cours",
		"Status_restore_starting": "début de la restauration",
		"Status_restore_in_progress": "restauration en cours",
		"Status_link_pending": "en attente de l'édition de liens",
		"Status_link_running": "édition de liens en cours"
	},
	reason_text : {
		"Reason_backup_done": "sauvegarde terminée",
		"Reason_restore_done": "restauration terminée",
		"Reason_archive_done": "archivage terminé",
		"Reason_nothing_to_do": "rien à faire",
		"Reason_backup_failed": "la sauvegarde a échoué",
		"Reason_restore_failed": "la restauration a échoué",
		"Reason_archive_failed": "l'archivage a échoué",
		"Reason_no_ping": "pas de ping",
		"Reason_backup_canceled_by_user": "sauvegarde annulée par l'utilisateur",
		"Reason_restore_canceled_by_user": "restauration annulée par l'utilisateur",
		"Reason_archive_canceled_by_user": "archivage annulé par l'utilisateur",
		"Disabled_OnlyManualBackups": "auto désactivé",  
		"Disabled_AllBackupsDisabled": "désactivé"	
	},
	type_text : {
		"full": "complète",
		"incr": "incrémentielle",
		"partial": "partielle"
	},

	username : null,
	backup_id: null,
	to : null,
	pwd : [],
	list : {},
	cart : {},

	init : function(username,backup_id)
	{
		this.username = username;
		this.backup_id = backup_id;
		var r = new XMLHttpRequest();
		r.onreadystatechange = function()
		{
  			if (this.readyState == 4)
  			{
  				if (this.status == 200)
				{
					var select = document.getElementById('user-backups-list');
					let value = JSON.parse(this.responseText);
					for (id of value)
					{
						let option = document.createElement("option");
						option.value = id;
						option.text = id;
						option.selected = (backup_id === id);
						select.add(option);
					}
					var backup_id = document.getElementById('user-backups-list').value;
					backuppc.update(backup_id);
					backuppc.backup_browse(backup_id);
				}
				else 
				{
				}
			}
		};
		r.open("get", "/backuppc/list", true);
		r.send();
	},

	human_size : function(size)
	{
		let i = 0;
		let units = ['octets','Ko','Mo','Go','To','Po'];
		while ((size > 1024) && (i <= 6))
		{
			size >>= 10;
			i++;
		}
		return `${size} ${units[i]}`;
	},

	disable_button : function(id)
	{
		let button = document.getElementById(id);
		button.setAttribute("disabled","");
		button.className = "btn btn-secondary";
	},
	
	enable_button : function(id,style="btn-success")
	{
		let button = document.getElementById(id);
		button.removeAttribute("disabled");
		button.className = "btn " + style;
	},

	update_list : function(list)
	{
		var select = document.getElementById('user-backups-list');
		for (backup_id of list)
		{
			let option = document.createElement('option');
			option.value = backup_id;
			option.text = backup_id;
			option.selected = (backup_id === id);
			select.add(option);
		}
	},

	add_to_cart : function(path,size,date)
	{
		this.cart[path] = [size,date];

	},

	_child_entry : function(path,entry,is_dir)
	{
		let child = document.createElement("tr");
		let size = (entry.size === null)?"":backuppc.human_size(entry.size);
		let date = (entry.date === null)?"":(new Date(entry.date * 1000)).toLocaleString();
		let cart = (entry.can_add)?`<button type="button" class="btn btn-primary bi-arrow-right" onclick="backuppc.backup_add('${path}/${entry.name}')"></button>`:"";
		if (is_dir)
			child.innerHTML = `<td><a class="bi-folder2" onclick="backuppc.backup_browse('${path}/${entry.name}')"> ${entry.label}</a></td><td>${size}</td><td>${date}</td><td>${cart}</td>`;
		else
			child.innerHTML = `<td><p class="bi-file-earmark"> ${entry.label}</a></td><td>${size}</td><td>${date}</td><td>${cart}</td>`;
		return child;
	},

	backup_browse : function(path)
	{
		var request = new XMLHttpRequest();
		request.onreadystatechange = function()
		{
	  		if (this.readyState == 4)
	  		{
	  			if (this.status == 200)
				{
					let catalog = JSON.parse(this.responseText);
					console.log(catalog);
					var browse = document.getElementById('backup-browse');
					browse.innerHTML = '';
					backuppc.list = {};
					var root = path.substring(0,path.lastIndexOf('/'));
					if (root !== '')
					{
						let child = document.createElement("tr");
						child.innerHTML = `<td><a class="bi-arrow-bar-left" onclick="backuppc.backup_browse('${root}')"> en arrière</a></td><td></td><td></td>`;
						browse.appendChild(child);
					}
					for (entry of catalog.dirs)
					{
						if (entry.can_add)
							backuppc.list[`${path}/${entry.name}`] = [entry.size,entry.date];
						browse.appendChild(backuppc._child_entry(path,entry,true));
					}
					for (entry of catalog.files)
					{
						backuppc.list[`${path}/${entry.name}`] = [entry.size,entry.date];
						browse.appendChild(backuppc._child_entry(path,entry,false));
					}
					backuppc.pwd = path;
					//document.getElementById('browse-path').innerHTML = path;
				}
				else if (this.status == 404) 
				{
					document.getElementById('backup_browse').innerHTML = 'aucune sauvegarde';
				}
			}
		};
		request.open("put", "/backuppc/catalog", true);
		request.send(JSON.stringify(path));
	},

	display_status : function(status)
	{
		document.getElementById('host-current-ip').innerHTML = status.current_ip;
		document.getElementById('host-static-ip').innerHTML = status.static_ip;
		document.getElementById('status').innerHTML = this.status_text[status.state] + " (" + this.reason_text[status.reason] + ")";
		document.getElementById('lastGood').innerHTML = (new Date(status.lastGoodBackupTime * 1000)).toLocaleString() + " (" + backuppc.type_text[status.type] + ")";
//		document.getElementById('host-quota').innerHTML = Math.round(status.size * 100 / 200000000000) + '%';
	},

	update_status : function(status)
	{
		if (status.state === "Status_idle")
		{
			this.enable_button("full_save");
			this.disable_button("stop_save");
			clearTimeout(this.to);
		}
		else 
		{
			if ((status.state === "Status_backup_starting")
				|| (status.state === "Status_backup_in_progress"))
			{
				this.disable_button("full_save");
				this.enable_button("stop_save","btn-warning");
			}
			this.to = setTimeout(backuppc.update,2000);
		}
	},

	update : function(backup_id)
	{
		aja()
			.url('/backuppc/status:'+backup_id)
			.on('200',this.update_status.bind(this))
			.go();
/*		var r = new XMLHttpRequest();
		r.onreadystatechange = function()
		{
	  		if (this.readyState == 4)
	  		{
	  			if (this.status == 200)
				{
					let value = JSON.parse(this.responseText);
					console.log(value);
					backuppc.display_status(value);
					if (value.state === "Status_idle")
					{
						backuppc.enable_button("full_save");
//						enable_button("incr_save");
						backuppc.disable_button("stop_save");
						clearTimeout(backuppc.to);
					}
					else 
					{
						if ((value.state === "Status_backup_starting") || (value.state === "Status_backup_in_progress"))
						{
							backuppc.disable_button("full_save");
//							disable_button("incr_save");
							backuppc.enable_button("stop_save","btn-warning");
						}
						backuppc.to = setTimeout(backuppc.update,2000);
					}
					backuppc.backup_browse(backup_id);
				}
				else if (this.status == 404) 
				{
					document.getElementById('status').innerHTML = 'non sauvegardé';
					backuppc.disable_button("stop_save");
				}
			}
		};
		r.open("get", "/backuppc/status:"+backup_id, true);
		r.send();*/
	},

	start_backup : function(type)
	{
		var r = new XMLHttpRequest();
		r.onreadystatechange = function()
		{
	  		if (this.readyState == 4)
				backuppc.update();
		};
		r.open("get", "/simple/backup:" + host + "," + type, true);
		r.send();
	}

/*function remove_childs(parent)
{
    while (parent.firstChild)
        parent.removeChild(parent.firstChild);
}


function create_nested(data)
{
	var ul = document.createElement("ul");
	ul.setAttribute("class","nested active");
	for (let i = 0; i < data.length; i++)
	{
		if (! data[i][2])
			continue;
		var ele = document.createElement("li");
		if (data[i][1] > 2)
		{
			let span = document.createElement("span");
			span.classList.toggle("caret");
			span.addEventListener("click", function() {
		    	this.parentElement.querySelector(".nested").classList.toggle("active");
		    	this.classList.toggle("caret-down");
		  	});
		  	span.innerHTML = data[i][0];
		  	ele.appendChild(span);
		}
		else
			ele.innerHTML = data[i][0];
		ul.appendChild(ele);
	}
	return ul;
}

function update_files(backup_id,backup_num,path)
{
	let xhr = new XMLHttpRequest();
	xhr.onreadystatechange = function()
	{
  		if (this.readyState == 4)
  		{
			let data = JSON.parse(this.responseText);
			var dir_element = document.getElementById("dir_" + btoa(path));
			if (dir_element === null)
				console.log('raté');
			if (! dir_element.hasOwnProperty('is_loaded'))
			{
				dir_element.appendChild(create_nested(data));
				dir_element.is_loaded = true;
				dir_element.firstChild.classList.toggle("caret-down");
			}
			else
				console.log('is_loaded');
			var files_element = document.getElementById('backup_files');
			remove_childs(files_element);
			files_element.innerHTML = this.responseText;
  		}
	};
	xhr.open("get", "/simple/dirs:" + backup_id + "," + backup_num + "," + path, true);
	xhr.send();	
}*/

}

backuppc.init();