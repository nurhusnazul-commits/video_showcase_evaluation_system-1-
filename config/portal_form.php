<?php
/**
 * Bootstrap 5 markup for the Form helper. Used by AppController::usePortal().
 */
return [
    'label' => '<label class="form-label"{{attrs}}>{{text}}</label>',
    'input' => '<input type="{{type}}" name="{{name}}" class="form-control"{{attrs}}>',
    'select' => '<select name="{{name}}" class="form-select"{{attrs}}>{{content}}</select>',
    'textarea' => '<textarea name="{{name}}" class="form-control"{{attrs}}>{{value}}</textarea>',
    'inputContainer' => '<div class="mb-3">{{content}}{{help}}</div>',
    'inputContainerError' => '<div class="mb-3 has-error">{{content}}{{help}}{{error}}</div>',
    'error' => '<div class="error-text" id="{{id}}">{{content}}</div>',
];
