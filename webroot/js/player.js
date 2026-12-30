(function () {
    var box = document.querySelector('.vp');
    if (!box) {
        return;
    }
    var video = box.querySelector('video');
    var find = function (name) { return box.querySelector('.vp-' + name); };
    var seek = find('seek'), volume = find('volume'), playButton = find('play'), muteButton = find('mute');
    var speeds = [1, 1.5, 2], idleTimer, flashTimer;

    function clock(seconds) {
        seconds = Math.floor(seconds || 0);
        return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    }
    function wake() {
        box.classList.remove('idle');
        clearTimeout(idleTimer);
        idleTimer = setTimeout(function () { box.classList.add('idle'); }, 2500);
    }
    function flash(text) {
        var note = find('flash');
        note.textContent = text;
        note.classList.add('show');
        clearTimeout(flashTimer);
        flashTimer = setTimeout(function () { note.classList.remove('show'); }, 700);
    }
    function toggle() {
        if (video.paused) {
            video.play();
        } else {
            video.pause();
        }
    }
    function skip(amount) {
        var end = video.duration || 0;
        video.currentTime = Math.min(end, Math.max(0, video.currentTime + amount));
        flash((amount > 0 ? '+' : '-') + Math.abs(amount) + 's');
        wake();
    }
    function setVolume(value) {
        video.volume = Math.min(1, Math.max(0, value));
        video.muted = video.volume === 0;
    }
    function mute() {
        if (video.muted || video.volume === 0) {
            video.muted = false;
            if (video.volume === 0) {
                video.volume = 1;
            }
        } else {
            video.muted = true;
        }
    }
    function fullScreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            box.requestFullscreen();
        }
    }
    function update() {
        var ratio = video.duration ? video.currentTime / video.duration : 0;
        seek.value = Math.round(ratio * 1000);
        find('time').textContent = clock(video.currentTime) + ' / ' + clock(video.duration);
    }

    playButton.addEventListener('click', toggle);
    video.addEventListener('click', toggle);
    video.addEventListener('dblclick', fullScreen);
    find('back').addEventListener('click', function () { skip(-10); });
    find('forward').addEventListener('click', function () { skip(10); });
    muteButton.addEventListener('click', mute);
    find('full').addEventListener('click', fullScreen);
    find('speed').addEventListener('click', function () {
        video.playbackRate = speeds[(speeds.indexOf(video.playbackRate) + 1) % speeds.length];
        this.textContent = video.playbackRate + 'x';
    });
    seek.addEventListener('input', function () { video.currentTime = (seek.value / 1000) * (video.duration || 0); });
    volume.addEventListener('input', function () { setVolume(Number(volume.value)); });
    video.addEventListener('volumechange', function () {
        var silent = video.muted || video.volume === 0;
        volume.value = silent ? 0 : video.volume;
        muteButton.classList.toggle('off', silent);
    });
    video.addEventListener('play', function () { playButton.classList.add('playing'); box.classList.remove('paused'); wake(); });
    video.addEventListener('pause', function () { playButton.classList.remove('playing'); box.classList.add('paused'); });
    ['timeupdate', 'loadedmetadata', 'durationchange'].forEach(function (name) { video.addEventListener(name, update); });
    box.addEventListener('mousemove', wake);
    box.addEventListener('touchstart', wake);

    // Keyboard works anywhere on the page, except while filling in the offer form.
    document.addEventListener('keydown', function (event) {
        if (event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }
        var target = event.target;
        if (!box.contains(target) && target.closest('input, textarea, select, button, a')) {
            return;
        }
        var actions = {
            ' ': toggle,
            k: toggle,
            ArrowLeft: function () { skip(-10); },
            j: function () { skip(-10); },
            ArrowRight: function () { skip(10); },
            l: function () { skip(10); },
            ArrowUp: function () { setVolume(video.volume + 0.1); },
            ArrowDown: function () { setVolume(video.volume - 0.1); },
            m: mute,
            f: fullScreen
        };
        var action = actions[event.key.length === 1 ? event.key.toLowerCase() : event.key];
        if (action) {
            event.preventDefault();
            action();
            wake();
        }
    });

    // The rewind / fast-forward media keys on some keyboards.
    if ('mediaSession' in navigator) {
        var keys = { seekbackward: -10, previoustrack: -10, seekforward: 10, nexttrack: 10 };
        Object.keys(keys).forEach(function (name) {
            try {
                navigator.mediaSession.setActionHandler(name, function () { skip(keys[name]); });
            } catch (error) {
                // This browser does not support that key.
            }
        });
    }
})();
