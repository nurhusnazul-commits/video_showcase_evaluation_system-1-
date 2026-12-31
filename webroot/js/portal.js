// Show / hide button on every password box.
document.querySelectorAll('input[type=password]').forEach(function (input) {
    var wrap = document.createElement('div');
    wrap.className = 'pw';
    input.parentNode.insertBefore(wrap, input);
    var button = document.createElement('button');
    button.type = 'button';
    button.textContent = 'Show';
    button.setAttribute('aria-label', 'Show password');
    wrap.append(input, button);
    button.addEventListener('click', function () {
        var hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        button.textContent = hidden ? 'Hide' : 'Show';
        button.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
    });
});

// "Add user": show only the fields that fit the chosen role.
var role = document.querySelector('select[data-role-picker]');
if (role) {
    var update = function () {
        document.querySelectorAll('[data-role]').forEach(function (group) {
            var match = group.dataset.role.split(' ').includes(role.value);
            group.hidden = !match;
            group.disabled = !match; // Disabled fields are not sent or validated.
        });
    };
    role.addEventListener('change', update);
    update();
}
