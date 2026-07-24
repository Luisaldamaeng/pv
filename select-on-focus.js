(function() {
    document.addEventListener('focusin', function(e) {
        var target = e.target;
        if (target.tagName === 'INPUT' && target.type === 'text' || target.tagName === 'TEXTAREA') {
            target.select();
        }
    });

    document.addEventListener('keydown', function(e) {
        var target = e.target;
        if (e.key === 'Delete' && (target.tagName === 'INPUT' && target.type === 'text' || target.tagName === 'TEXTAREA')) {
            target.value = '';
        }
    });
})();
