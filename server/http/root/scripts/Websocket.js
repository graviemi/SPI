var BackupPCWebSocket = (function () {

	var _url = '';

	function construct(url) {
		_url = url;
	};

	construct.prototype.connect = function() {
		this.ws = new WebSocket(`wss://${document.location.hostname}${_url}`);
//		this.ws.onopen = this.authenticate.bind(this);
		this.ws.onopen = this.onopen.bind(this);
		this.ws.onerror = this.onerror.bind(this);
		this.ws.onclose = this.onclose.bind(this);
		this.ws.onmessage = this.onmessage.bind(this);
	}

	construct.prototype.authenticate = function(event) {
		this.ws.send(JSON.stringify({"id":this.id}));
		this.onopen(event);
	}

	construct.prototype.onopen = function(event) {
	}

	construct.prototype.onerror = function(event) {
		console.log(`erreur : ${event.data}`);
	}

	construct.prototype.onclose = function(event) {
	}

	construct.prototype.onmessage = function(event)
	{
		console.log(event.data);
/*		try
		{
			if (event.data.length > 0)
			{
				let obj = JSON.parse(event.data);
				if ("message" in obj) {
					this.write(obj.message,"message");
				}
				else if ("error" in obj) {
					this.write(obj.error,"error");
				}
				else if ("debug" in obj) {
					console.log(obj);
				}
				else if ("exception" in obj)
				{
					this.ws.close();
					alert("exception : " + obj.exception + "\n"
						+ "fichier : " + obj.file + "\n"
						+ "ligne : " + obj.line);
				}
				else if (("action" in obj) && ("data" in obj))
				{
					if ((typeof this[obj.action]) === "function")
						this[obj.action](obj.data);
					else
						this.write("action non reconnue : " + obj.action,"error");
				}
				else
					console.log(obj);
			}
		}
		catch (e)
		{
			this.write(e + " : " + event.data,"error");
			this.ws.close();
		}*/
	}

	return construct;
}());
