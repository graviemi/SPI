
function authenticate() {
	let login = document.getElementById('login');
	let password = document.getElementById('password');
	console.log(login);
	aja()
		.method('put')
		.url('/login')
		.body({'login':login.value,'password':password.value})
		.on('200',function (result) {
			location.reload();
		})
		.on('403', function (result) {
			let form = document.getElementById('login-form');
			form.classList.remove('no');
			let ow = form.offsetWidth;
			form.classList.add('no');
			login.value = '';
			password.value = '';
		})
		.go();
};
