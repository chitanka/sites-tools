(function () {
	var sidebar = document.getElementById('navigation');
	var main = document.getElementById('main-content');
	var wrapper = document.getElementById('content-wrapper');
	if (!sidebar || !main || !wrapper || !sidebar.querySelector('.sidebar-menu')) {
		return;
	}

	var box = document.createElement('div');
	box.innerHTML = '<a href="#hide-sidebar" class="sidebar-toggle hide-toggle fa-stack" title="Скриване на менюто">'
		+ '<span class="fa fa-bars fa-stack-1x"></span>'
		+ '<span class="fa fa-ban fa-stack-2x text-warning"></span>'
		+ '</a>'
		+ '<a href="#navigation" class="sidebar-toggle show-toggle hide fa fa-bars" title="Показване на менюто"></a>';
	wrapper.appendChild(box);

	var hideLink = box.querySelector('.hide-toggle');
	var showLink = box.querySelector('.show-toggle');

	function sidebarIsColumn() {
		return window.getComputedStyle(sidebar).float !== 'none';
	}

	function setHidden(hidden) {
		sidebar.style.display = hidden ? 'none' : '';
		if (hidden) {
			main.classList.add('no-sidebar');
		} else {
			main.classList.remove('no-sidebar');
		}
		hideLink.classList.toggle('hide', hidden);
		showLink.classList.toggle('hide', !hidden);
	}

	box.addEventListener('click', function (event) {
		var link = event.target.closest('a');
		if (!link) {
			return;
		}
		event.preventDefault();
		if (!sidebarIsColumn()) {
			sidebar.scrollIntoView({ behavior: 'smooth' });
			return;
		}
		setHidden(sidebar.style.display !== 'none');
		link.blur();
	});
})();
