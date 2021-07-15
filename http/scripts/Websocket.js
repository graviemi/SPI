var BackupPCWebSocket = (function () {

	var _ws = null;
	var _url = '';

	function construct(url) {
		_url = url;
	};

	construct.prototype.connect = function() {
		_ws = new WebSocket(`wss://${document.location.hostname}${_url}`);
		_ws.onopen = this.onopen.bind(this);
		_ws.onerror = this.onerror.bind(this);
		_ws.onclose = this.onclose.bind(this);
		_ws.onmessage = this.onmessage.bind(this);
	}

	construct.prototype.send = function(string) {
		_ws.send(string);
	}

	construct.prototype.onopen = function(event) {}

	construct.prototype.onerror = function(event) {
		console.log(`erreur : ${event.data}`);
	}

	construct.prototype.onclose = function(event) {}

	construct.prototype.onmessage = function(event) {}

	return construct;
}());
