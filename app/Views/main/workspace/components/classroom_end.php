        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnToggleFocus = document.getElementById('btnToggleFocusMode');
    const btnExitFocus = document.getElementById('btnExitFocusMode');
    const btnToggleRail = document.getElementById('btnToggleClsRail');
    const btnCloseMobile = document.getElementById('btnCloseMobileSyllabus');
    const frame = document.getElementById('wspClsFrame');
    const rail = document.getElementById('wspClsRail');
    const backdrop = document.getElementById('wspDrawerBackdrop');

    function setFocusMode(enable) {
        if (enable) {
            document.body.classList.add('ws-focus-mode');
            localStorage.setItem('ws_focus_mode', 'true');
        } else {
            document.body.classList.remove('ws-focus-mode');
            localStorage.setItem('ws_focus_mode', 'false');
        }
    }

    function setMobileRail(open) {
        if (!rail || !backdrop) return;
        rail.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
    }

    if (localStorage.getItem('ws_focus_mode') === 'true') {
        setFocusMode(true);
    }

    if (btnToggleFocus) {
        btnToggleFocus.addEventListener('click', function () {
            setFocusMode(!document.body.classList.contains('ws-focus-mode'));
        });
    }

    if (btnExitFocus) {
        btnExitFocus.addEventListener('click', function () {
            setFocusMode(false);
        });
    }

    if (btnToggleRail) {
        btnToggleRail.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                setMobileRail(!rail.classList.contains('is-open'));
            } else if (frame) {
                frame.classList.toggle('is-rail-collapsed');
            }
        });
    }

    if (btnCloseMobile) {
        btnCloseMobile.addEventListener('click', function () {
            setMobileRail(false);
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setMobileRail(false);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (document.body.classList.contains('ws-focus-mode')) {
                setFocusMode(false);
            }
            setMobileRail(false);
        }
    });
});
</script>
