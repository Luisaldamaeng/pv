(function() {
    document.addEventListener('focusin', function(e) {
        var target = e.target;
        if (target.tagName === 'INPUT' && (target.type === 'text' || target.type === 'number' || target.type === 'search') || target.tagName === 'TEXTAREA') {
            target.select();
        }
    });

    document.addEventListener('keydown', function(e) {
        var target = e.target;
        if (e.key === 'Delete' && (target.tagName === 'INPUT' && (target.type === 'text' || target.type === 'number' || target.type === 'search') || target.tagName === 'TEXTAREA')) {
            target.value = '';
        }
    });

    var style = document.createElement('style');
    style.textContent = 'input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]), select, textarea { border: 2px solid #333 !important; }';
    document.head.appendChild(style);
})();
