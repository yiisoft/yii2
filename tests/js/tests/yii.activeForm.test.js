var assert = require('chai').assert;
var sinon;
var jsdom = require('mocha-jsdom');

var fs = require('fs');
var vm = require('vm');

describe('yii.activeForm', function () {
    var yiiActiveFormPath = 'framework/assets/yii.activeForm.js';
    var yiiPath = 'framework/assets/yii.js';
    var jQueryPath = 'vendor/bower-asset/jquery/dist/jquery.js';
    var $;
    var $activeForm;

    function registerYii() {
        var code = fs.readFileSync(yiiPath);
        var script = new vm.Script(code);
        var sandbox = {window: window, document: window.document, jQuery: $};
        var context = new vm.createContext(sandbox);
        script.runInContext(context);
        return sandbox.window.yii;
    }

    function registerTestableCode() {
        var yii = registerYii();
        var code = fs.readFileSync(yiiActiveFormPath);
        var script = new vm.Script(code);
        var context = new vm.createContext({window: window, document: window.document, yii: yii});
        script.runInContext(context);
        /** This is a workaround for a jsdom issue, that prevents :hidden and :visible from working as expected.
         * @see https://github.com/jsdom/jsdom/issues/1048 */
        context.window.Element.prototype.getClientRects = function () {
            var node = this;
            while(node) {
                if(node === document) {
                    break;
                }
                if (!node.style || node.style.display === 'none' || node.style.visibility === 'hidden') {
                    return [];
                }
                node = node.parentNode;
            }
            return [{width: 100, height: 100}];
        };
    }

    var activeFormHtml = fs.readFileSync('tests/js/data/yii.activeForm.html', 'utf-8');
    var html = '<!doctype html><html><head><meta charset="utf-8"></head><body>' + activeFormHtml + '</body></html>';

    jsdom({
        html: html,
        src: fs.readFileSync(jQueryPath, 'utf-8'),
        url: "http://foo.bar"
    });

    before(function (done) {
        $ = window.$;
        registerTestableCode();
        sinon = require('sinon');
        $(function () {
            done();
        });
    });

    describe('validate method', function () {
        var windowSetTimeoutStub;
        var afterValidateSpy;

        beforeEach(function () {
            windowSetTimeoutStub = sinon.stub(window, 'setTimeout', function (callback) {
                callback();
            });
            afterValidateSpy = sinon.spy();
        });

        afterEach(function () {
            windowSetTimeoutStub.restore();
            afterValidateSpy.reset();
        });

        describe('with forceValidate parameter set to true', function () {
            it('should trigger manual form validation', function () {
                var inputId = 'name';

                $activeForm = $('#w0');
                $activeForm.yiiActiveForm([
                    {
                        id: inputId,
                        input: '#' + inputId
                    }
                ]).on('afterValidate', afterValidateSpy);

                $activeForm.yiiActiveForm('validate', true);
                // https://github.com/yiisoft/yii2/issues/14510
                assert.isTrue($activeForm.data('yiiActiveForm').validated);
                // https://github.com/yiisoft/yii2/issues/14186
                assert.isTrue(afterValidateSpy.calledOnce);
            });
        });

        describe('with disabled fields', function () {
            var inputTypes = {
                test_radio: 'radioList',
                test_checkbox: 'checkboxList',
                test_text: 'text input'
            };

            for (var key in inputTypes) {
                if (inputTypes.hasOwnProperty(key)) {
                    (function () {
                        var inputId = key;
                        it(inputTypes[key] + ' disabled field', function () {
                            $activeForm = $('#w1');
                            $activeForm.yiiActiveForm({
                                id: inputId,
                                input: '#' + inputId
                            });
                            $activeForm.yiiActiveForm('validate');

                            assert.isFalse($activeForm.data('yiiActiveForm').validated);
                        });
                    })();
                }
            }
        });

        describe('if at least one of the items is disabled', function () {
            it('validate radioList', function () {
                $activeForm = $('#w2');
                $activeForm.yiiActiveForm({
                    id: 'radioList',
                    input: '#radioList'
                });
                $activeForm.yiiActiveForm('validate');

                assert.isFalse($activeForm.data('yiiActiveForm').validated);
            });
        });

        describe('with ajax validation', function () {
            describe('with rapid validation of multiple fields', function () {
                it('should cancel overlapping ajax requests and not display outdated validation results', function () {
                    $activeForm = $('#w3');
                    $activeForm.yiiActiveForm([{
                        id: 'test-text2',
                        input: '#test-text2',
                        container: '.field-test-text2',
                        enableAjaxValidation: true
                    }, {
                        id: 'test-text3',
                        input: '#test-text3',
                        container: '.field-test-text3',
                        enableAjaxValidation: true
                    }], {
                        validationUrl: ''
                    });

                    let requests = [];
                    function fakeAjax(object) {
                        const request = {
                            jqXHR: {
                                getResponseHeader: function () {
                                    return null;
                                },
                                abort: function () {
                                    request.aborted = true;
                                }
                            },
                            aborted: false,
                            respond: function (response) {
                                if (this.aborted) {
                                    return;
                                }
                                object.success(response);
                                object.complete(this.jqXHR, '');
                            }
                        };
                        requests.push(request);
                        object.beforeSend(request.jqXHR, '');
                    }

                    const ajaxStub = sinon.stub($, 'ajax', fakeAjax);
                    $activeForm.yiiActiveForm('validateAttribute', 'test-text2');
                    assert.isTrue(requests.length === 1);
                    $activeForm.yiiActiveForm('validateAttribute', 'test-text3');
                    // When validateAttribute was called on text2, its value was valid.
                    // The value of text3 wasn't.
                    requests[0].respond({'test-text3': ['Field cannot be empty']});
                    // When validateAttribute was called on text3, its value was valid.
                    requests[1].respond([]);
                    assert.isTrue($activeForm.find('.field-test-text3').hasClass('has-success'));
                    ajaxStub.restore();
                });
            });
        })
    });

    it('should ignore blur after the form is destroyed', function () {
        var $form = $('<form><input id="field"></form>');
        $form.yiiActiveForm([{id: 'field', input: '#field', status: 3}]);
        $form.yiiActiveForm('destroy');

        assert.doesNotThrow(function () {
            $form.find('input').triggerHandler('blur');
        });
    });

    describe('resetForm method', function () {
        var windowSetTimeoutStub;

        beforeEach(function () {
            windowSetTimeoutStub = sinon.stub(window, 'setTimeout', function (callback) {
                callback();
            });
        });

        afterEach(function () {
            windowSetTimeoutStub.restore();
        });

        it('should remove classes from error element', function () {
            var inputId = 'name';
            var $input = $('#' + inputId);
            var options = {
                validatingCssClass: 'validating',
                errorCssClass: 'error',
                successCssClass: 'success',
                validationStateOn: 'input'
            };

            $activeForm = $('#w0');
            $activeForm.yiiActiveForm('destroy');
            $activeForm.yiiActiveForm([
                {
                    id: inputId,
                    input: '#' + inputId
                }
            ], options);

            $input.addClass(options.validatingCssClass);
            $input.addClass(options.errorCssClass);
            $input.addClass(options.successCssClass);
            $input.addClass('test');
            $activeForm.yiiActiveForm('resetForm');
            assert.isFalse($input.hasClass(options.validatingCssClass));
            assert.isFalse($input.hasClass(options.errorCssClass));
            assert.isFalse($input.hasClass(options.successCssClass));
            assert.isTrue($input.hasClass('test'));
        });
    });

    describe('events', function () {
        describe('afterValidateAttribute', function () {
            var afterValidateAttributeSpy;
            var eventData;

            before(function () {
                afterValidateAttributeSpy = sinon.spy(function (event, data) {
                    eventData = data;
                });
            });

            after(function () {
                afterValidateAttributeSpy.reset();
            });

            // https://github.com/yiisoft/yii2/issues/14318

            it('should allow to get updated attribute value', function () {
                var inputId = 'name';
                var $input = $('#' + inputId);

                $activeForm = $('#w0');
                $activeForm.yiiActiveForm([
                    {
                        id: inputId,
                        input: '#' + inputId
                    }
                ]).on('afterValidateAttribute', afterValidateAttributeSpy);

                $input.val('New value');
                $activeForm.yiiActiveForm('updateAttribute', inputId);
                assert.equal('New value', eventData.value);
            });

            // https://github.com/yiisoft/yii2/issues/8225

            it('the value of the checkboxes must be an array', function () {
                var inputId = 'test_checkbox';
                var $input = $('#' + inputId);

                $activeForm = $('#w1');
                $activeForm.yiiActiveForm('destroy');
                $activeForm.yiiActiveForm([
                    {
                        id: inputId,
                        input: '#' + inputId
                    }
                ]).on('afterValidateAttribute', afterValidateAttributeSpy);

                $input.find('input').prop('checked', true);
                $activeForm.yiiActiveForm('updateAttribute', inputId);
                var value = eventData.value;
                assert.isArray(value);
                assert.deepEqual(['1', '0'], value);
            });
        });

        describe('afterValidate', function () {
            var afterValidateSpy;
            var eventData = null;

            before(function () {
                afterValidateSpy = sinon.spy(function (event, data) {
                    eventData = data;
                });
            });

            after(function () {
                afterValidateSpy.reset();
            });

            // https://github.com/yiisoft/yii2/issues/12080

            it('afterValidate should trigger when not submitting', function () {
                var inputId = 'name',
                    $input = $('#' + inputId);

                $activeForm = $('#w0');
                $activeForm.yiiActiveForm(
                    [{
                        "id": inputId,
                        "name": "name",
                        input: '#' + inputId
                    }], []).on('afterValidate', afterValidateSpy);

                $activeForm.yiiActiveForm('validate');
                assert.notEqual(null, eventData);
            });
        });
    });

    // https://github.com/yiisoft/yii2/issues/20217

    describe('validationDelay', function () {
        var inputId = 'test-text4';
        var $input;
        var windowSetTimeoutStub;
        var delays;

        before(function () {
            $activeForm = $('#w4');
            $activeForm.yiiActiveForm([
                {
                    id: inputId,
                    input: '#' + inputId,
                    container: '.field-' + inputId,
                    validateOnType: true,
                    validationDelay: 500
                }
            ]);
            $input = $('#' + inputId);
        });

        beforeEach(function () {
            delays = [];
            windowSetTimeoutStub = sinon.stub(window, 'setTimeout', function (callback, delay) {
                delays.push(delay);
                callback();
            });
        });

        afterEach(function () {
            windowSetTimeoutStub.restore();
            $activeForm.yiiActiveForm('find', inputId).validationDelay = 500;
        });

        it('should be applied while the user is typing', function () {
            $input.val('typed value').trigger('keyup');
            assert.deepEqual([500], delays);
        });

        it('should be honored while the user is typing when it is set to 0', function () {
            $activeForm.yiiActiveForm('find', inputId).validationDelay = 0;
            $input.val('instantly validated value').trigger('keyup');
            assert.deepEqual([0], delays);
        });

        it('should not be applied when the input loses focus', function () {
            $input.val('blurred value').trigger('blur');
            assert.deepEqual([0], delays);
        });

        it('should not be applied when a change is detected on the input', function () {
            $input.val('changed value').trigger('change');
            assert.deepEqual([0], delays);
        });

        it('should not be applied when the validation is triggered manually', function () {
            $input.val('manually validated value');
            $activeForm.yiiActiveForm('validateAttribute', inputId);
            assert.deepEqual([0], delays);
        });

        it('should leave pending validation alone while submitting', function () {
            var data = $activeForm.data('yiiActiveForm');
            var attribute = $activeForm.yiiActiveForm('find', inputId);
            var status = attribute.status;
            data.submitting = true;
            [0, 1, 2].forEach(function (state) {
                attribute.status = state;
                $input.trigger('blur');
            });
            data.submitting = false;
            attribute.status = status;
            assert.deepEqual(delays, []);
        });

        it('should flush a pending typing delay on blur', function () {
            windowSetTimeoutStub.restore();
            windowSetTimeoutStub = sinon.stub(window, 'setTimeout');
            $input.val('pending typed value').trigger('keyup').trigger('blur');
            assert.equal(windowSetTimeoutStub.firstCall.args[1], 500);
            assert.equal(windowSetTimeoutStub.secondCall.args[1], 0);
        });
    });

    describe('submission with a native submitter', function () {
        var $form;
        var $button;
        var $alternative;
        var windowSetTimeoutStub;
        var callbacks;
        var submitted;

        beforeEach(function () {
            callbacks = [];
            submitted = [];
            windowSetTimeoutStub = sinon.stub(window, 'setTimeout', function (callback) {
                callbacks.push(callback);
            });
            $form = $('<form id="external-submit-form" method="post" action="/save">' +
                '<button type="submit" name="operation" value="save">Save</button></form>').appendTo('body');
            $button = $('<button type="submit" form="external-submit-form" name="operation" value="publish" ' +
                'formaction="/publish" formmethod="get">Publish</button>').appendTo('body');
            $alternative = $('<button type="submit" form="external-submit-form" name="other" value="preview" ' +
                'formaction="/preview">Preview</button>').appendTo('body');
        });

        afterEach(function () {
            windowSetTimeoutStub.restore();
            $form.remove();
            $button.remove();
            $alternative.remove();
        });

        function initForm(attributes) {
            $form.yiiActiveForm(attributes || []).on('submit', function (event) {
                if ($form.data('yiiActiveForm').validated) {
                    submitted.push({
                        action: $form.attr('action'),
                        method: $form.attr('method'),
                        data: $form.serializeArray()
                    });
                }
                event.preventDefault();
            });
        }

        function nativeSubmit(submitter) {
            var event;
            if (typeof window.SubmitEvent === 'function') {
                event = new window.SubmitEvent('submit', {
                    bubbles: true,
                    cancelable: true,
                    submitter: submitter
                });
            } else {
                // Fall back for DOM implementations without SubmitEvent.
                event = document.createEvent('Event');
                event.initEvent('submit', true, true);
                event.submitter = submitter;
            }
            $form[0].dispatchEvent(event);
        }

        function completeValidation() {
            assert.lengthOf(callbacks, 1);
            callbacks.shift()();
        }

        function publishSubmission() {
            return {
                action: '/publish',
                method: 'get',
                data: [{name: 'operation', value: 'publish'}]
            };
        }

        it('should capture a native submitter after overlapping synthetic submissions finish', function () {
            var $otherForm = $('<form method="post" action="/other"></form>').appendTo('body');
            $otherForm.yiiActiveForm([]).on('submit', function (event) {
                event.preventDefault();
            });

            try {
                initForm();
                $otherForm.trigger('submit');
                $form.trigger('submit');
                assert.lengthOf(callbacks, 2);
                callbacks.shift()();
                completeValidation();
                assert.deepEqual(submitted, [{
                    action: '/save',
                    method: 'post',
                    data: [{name: 'operation', value: 'save'}]
                }]);

                nativeSubmit($button[0]);
                completeValidation();
                assert.deepEqual(submitted[1], publishSubmission());
            } finally {
                $otherForm.remove();
            }
        });

        it('should preserve the name, value and form options of a submitter outside the form', function () {
            initForm();
            nativeSubmit($button[0]);
            completeValidation();

            assert.deepEqual(submitted, [publishSubmission()]);
            assert.strictEqual($form.attr('action'), '/save');
            assert.strictEqual($form.attr('method'), 'post');
        });

        it('should preserve the value of a button without an explicit type', function () {
            $button.removeAttr('type');
            initForm();
            nativeSubmit($button[0]);
            completeValidation();

            assert.deepEqual(submitted, [publishSubmission()]);
        });

        it('should not reuse a canceled external submitter for a later synthetic submission', function () {
            initForm();
            $form.one('beforeValidate', function () {
                return false;
            });
            nativeSubmit($button[0]);
            assert.lengthOf(callbacks, 0);

            $form.trigger('submit');
            completeValidation();

            assert.deepEqual(submitted, [{
                action: '/save',
                method: 'post',
                data: [{name: 'operation', value: 'save'}]
            }]);
        });

        it('should restore the native overrides if beforeSubmit cancels the validated replay', function () {
            initForm();
            $form.one('beforeSubmit', function () {
                return false;
            });
            nativeSubmit($button[0]);
            completeValidation();
            assert.deepEqual(submitted, []);
            assert.strictEqual($form.attr('action'), '/save');

            $form.trigger('submit');
            completeValidation();
            assert.deepEqual(submitted, [{
                action: '/save',
                method: 'post',
                data: [{name: 'operation', value: 'save'}]
            }]);
        });

        it('should preserve an existing hidden field that has the native submitter name', function () {
            $form.append('<input type="hidden" name="operation" value="existing">');
            initForm();
            nativeSubmit($button[0]);
            completeValidation();

            var expected = publishSubmission();
            expected.data.unshift({name: 'operation', value: 'existing'});
            assert.deepEqual(submitted, [expected]);
            assert.deepEqual($form.serializeArray(), [{name: 'operation', value: 'existing'}]);
        });

        it('should not retain the first external submitter or its hidden input on a later native submission', function () {
            initForm();
            nativeSubmit($button[0]);
            completeValidation();
            nativeSubmit($alternative[0]);
            completeValidation();

            assert.deepEqual(submitted, [publishSubmission(), {
                action: '/preview',
                method: 'post',
                data: [{name: 'other', value: 'preview'}]
            }]);
            assert.lengthOf($form.find('input[type="hidden"]'), 0);
        });

        it('should not let a second native submit overwrite the one being validated', function () {
            initForm();
            nativeSubmit($button[0]);
            nativeSubmit($alternative[0]);
            completeValidation();

            assert.deepEqual(submitted, [publishSubmission()]);
        });

        it('should not serialize the first in-form button for a native submission without a submitter', function () {
            initForm();
            nativeSubmit(null);
            completeValidation();

            assert.deepEqual(submitted, [{
                action: '/save',
                method: 'post',
                data: []
            }]);
        });

        it('should preserve explicit empty native action overrides', function () {
            $button.attr('formaction', '');
            initForm();
            nativeSubmit($button[0]);
            completeValidation();

            var expected = publishSubmission();
            expected.action = '';
            assert.deepEqual(submitted, [expected]);
            assert.strictEqual($form.attr('action'), '/save');
        });

        it('should leave a pending native submission unchanged when yii.js handles a second action', function () {
            var $link = $('<a href="/other" data-method="get">Other</a>').data('params', {redirect: 'other'})
                .appendTo($form);
            initForm();
            nativeSubmit($alternative[0]);
            window.yii.handleAction($link);

            assert.strictEqual($form.attr('action'), '/save');
            assert.strictEqual($form.attr('method'), 'post');
            assert.lengthOf($form.find('input[name="redirect"]'), 0);
            completeValidation();

            assert.deepEqual(submitted, [{
                action: '/preview',
                method: 'post',
                data: [{name: 'other', value: 'preview'}]
            }]);
        });

        it('should restore the live form options after a canceled native submission', function () {
            initForm();
            $form.attr({action: '/save/123', target: ''}).removeAttr('method');
            $button.attr({formtarget: 'preview', formenctype: 'multipart/form-data'});
            $form.one('beforeSubmit', function () {
                return false;
            });

            nativeSubmit($button[0]);
            completeValidation();

            assert.deepEqual(submitted, []);
            assert.strictEqual($form.attr('action'), '/save/123');
            assert.strictEqual($form.attr('target'), '');
            assert.isUndefined($form.attr('method'));
            assert.isUndefined($form.attr('enctype'));
        });

        ['directly', 'in a fieldset'].forEach(function (mode) {
            function disableButton() {
                if (mode === 'directly') {
                    $button.prop('disabled', true);
                } else {
                    $button.wrap('<fieldset disabled></fieldset>');
                }
                assert.isTrue($button.is(':disabled'));
            }

            function unwrapButton() {
                if (mode === 'in a fieldset') {
                    $button.unwrap();
                }
            }

            it('should omit a native submitter disabled ' + mode + ' from the replay data', function () {
                disableButton();
                try {
                    initForm();
                    nativeSubmit($button[0]);
                    completeValidation();

                    var expected = publishSubmission();
                    expected.data = [];
                    assert.deepEqual(submitted, [expected]);
                } finally {
                    unwrapButton();
                }
            });

            it('should omit a native submitter disabled ' + mode + ' from AJAX validation data', function () {
                $form.append('<div class="field-native-email"><input name="email" id="native-email"></div>');
                disableButton();
                initForm([{
                    id: 'native-email',
                    input: '#native-email',
                    container: '.field-native-email',
                    enableAjaxValidation: true
                }]);
                var ajaxStub = sinon.stub($, 'ajax');
                try {
                    nativeSubmit($button[0]);
                    assert.isTrue(ajaxStub.calledOnce);
                    var options = ajaxStub.firstCall.args[0];
                    options.error();
                    assert.notInclude(options.data, 'operation=');
                } finally {
                    ajaxStub.restore();
                    unwrapButton();
                }
            });
        });

        it('should allow a new submit after an exception in native validation', function () {
            initForm();
            $form.one('beforeValidate', function () {
                throw new Error('validation failed');
            });

            assert.throws(function () {
                $form.yiiActiveForm('submitForm', $.Event('submit', {originalEvent: {submitter: $button[0]}}));
            }, /validation failed/);

            nativeSubmit($alternative[0]);
            completeValidation();

            assert.deepEqual(submitted, [{
                action: '/preview',
                method: 'post',
                data: [{name: 'other', value: 'preview'}]
            }]);
        });

        describe('native submission after a legacy synthetic submission', function () {
            var $preview;
            beforeEach(function () {
                $form.find('button').attr('name', 'operation[]');
                $preview = $('<button type="submit" name="operation[]" value="preview">Preview</button>')
                    .appendTo($form);
            });

            function submitPreview() {
                $preview.trigger('mouseup');
                nativeSubmit($preview[0]);
            }

            it('should replace only the previous generated submitter value', function () {
                initForm();
                $form.trigger('submit');
                completeValidation();
                assert.deepEqual(submitted[0].data, [{name: 'operation[]', value: 'save'}]);
                assert.lengthOf($form.find('input[type="hidden"]'), 1);

                $button.attr('name', 'operation[]');
                nativeSubmit($button[0]);
                completeValidation();

                assert.deepEqual(submitted[1], {
                    action: '/publish',
                    method: 'get',
                    data: [{name: 'operation[]', value: 'publish'}]
                });
            });

            it('should keep staged validate-only behavior when the form is subsequently submitted', function () {
                initForm();
                $form.data('yiiActiveForm').validate_only = true;
                $form.yiiActiveForm('validate', true);
                completeValidation();
                assert.lengthOf(submitted, 0);

                nativeSubmit($form.find('button')[0]);

                assert.lengthOf(callbacks, 0);
                assert.deepEqual(submitted[0].data, [{name: 'operation[]', value: 'save'}]);
            });

            it('should exclude the stale generated value from native AJAX validation, retaining user fields', function () {
                $form.append('<input type="hidden" name="retained" value="user">' +
                    '<div class="field-native-email"><input name="email" id="native-email"></div>');
                initForm([{
                    id: 'native-email',
                    input: '#native-email',
                    container: '.field-native-email',
                    enableAjaxValidation: true
                }]);

                var ajaxStub = sinon.stub($, 'ajax');
                try {
                    $form.trigger('submit');
                    assert.isTrue(ajaxStub.calledOnce);
                    ajaxStub.firstCall.args[0].success({});
                    assert.deepEqual(submitted[0].data, [
                        {name: 'retained', value: 'user'},
                        {name: 'email', value: ''},
                        {name: 'operation[]', value: 'save'}
                    ]);

                    submitPreview();
                    assert.isTrue(ajaxStub.calledTwice);
                    var options = ajaxStub.secondCall.args[0];
                    var params = new URLSearchParams(options.data);
                    assert.deepEqual(params.getAll('operation[]'), ['preview']);
                    assert.deepEqual(params.getAll('retained'), ['user']);
                    options.success({});

                    assert.deepEqual(submitted[1].data, [
                        {name: 'retained', value: 'user'},
                        {name: 'email', value: ''},
                        {name: 'operation[]', value: 'preview'}
                    ]);
                    assert.strictEqual($form.find('input[name="retained"]').val(), 'user');
                } finally {
                    ajaxStub.restore();
                }
            });
        });

        describe('failed submissions', function () {
            it('should allow a native retry after a synchronous synthetic validation exception', function () {
                initForm();
                $form.one('beforeValidate', function () {
                    throw new Error('synthetic validation failed');
                });

                assert.throws(function () {
                    $form.yiiActiveForm('submitForm');
                }, /synthetic validation failed/);

                nativeSubmit($button[0]);
                completeValidation();
                assert.deepEqual(submitted, [publishSubmission()]);
            });

            it('should allow a native retry after a timer-based validation completion throws', function () {
                initForm();
                $form.one('afterValidate', function () {
                    throw new Error('validation completion failed');
                });

                nativeSubmit($button[0]);
                assert.throws(completeValidation, /validation completion failed/);

                nativeSubmit($alternative[0]);
                completeValidation();
                assert.deepEqual(submitted, [{
                    action: '/preview',
                    method: 'post',
                    data: [{name: 'other', value: 'preview'}]
                }]);
            });

            it('should finalize only the failing action while another form validates', function () {
                var $otherForm = $('<form method="post" action="/original"></form>').appendTo('body');
                var $firstLink = $('<a href="/first" data-method="get">First</a>').data('params', {first: 'one'})
                    .appendTo($form);
                var $otherLink = $('<a href="/second" data-method="get">Second</a>').data('params', {second: 'two'})
                    .appendTo($otherForm);
                $otherForm.yiiActiveForm([]).on('submit', function (event) {
                    event.preventDefault();
                });

                try {
                    initForm();
                    $form.one('afterValidate', function () {
                        throw new Error('first validation failed');
                    });
                    window.yii.handleAction($firstLink);
                    window.yii.handleAction($otherLink);
                    assert.lengthOf(callbacks, 2);

                    var completeFirst = callbacks.shift();
                    var completeOther = callbacks.shift();
                    assert.throws(completeFirst, /first validation failed/);
                    // jQuery can schedule the $.when() restoration callback.
                    for (var i = 0; callbacks.length && i < 5; i++) {
                        callbacks.shift()();
                    }
                    assert.lengthOf(callbacks, 0);
                    assert.strictEqual($form.attr('action'), '/save');
                    assert.strictEqual($form.attr('method'), 'post');
                    assert.lengthOf($form.find('input[name="first"]'), 0);
                    assert.strictEqual($otherForm.attr('action'), '/second');
                    assert.strictEqual($otherForm.attr('method'), 'get');
                    assert.lengthOf($otherForm.find('input[name="second"]'), 1);

                    completeOther();
                    for (var j = 0; callbacks.length && j < 5; j++) {
                        callbacks.shift()();
                    }
                    assert.lengthOf(callbacks, 0);
                    assert.strictEqual($otherForm.attr('action'), '/original');
                    assert.strictEqual($otherForm.attr('method'), 'post');
                    assert.lengthOf($otherForm.find('input[name="second"]'), 0);
                } finally {
                    $otherForm.remove();
                }
            });

            it('should not finalize another form when a native validation completion throws', function () {
                var $otherForm = $('<form method="post" action="/original"></form>').appendTo('body');
                var $link = $('<a href="/other" data-method="get">Other</a>').data('params', {redirect: 'other'})
                    .appendTo($otherForm);
                var otherSubmitted = [];
                $otherForm.yiiActiveForm([]).on('submit', function (event) {
                    if ($otherForm.data('yiiActiveForm').validated) {
                        otherSubmitted.push({
                            action: $otherForm.attr('action'),
                            method: $otherForm.attr('method'),
                            data: $otherForm.serializeArray()
                        });
                    }
                    event.preventDefault();
                });

                try {
                    initForm();
                    $form.one('afterValidate', function () {
                        throw new Error('validation completion failed');
                    });
                    nativeSubmit($button[0]);
                    window.yii.handleAction($link);
                    assert.lengthOf(callbacks, 2);

                    assert.throws(callbacks.shift(), /validation completion failed/);
                    assert.strictEqual($otherForm.attr('action'), '/other');
                    assert.strictEqual($otherForm.attr('method'), 'get');
                    assert.lengthOf($otherForm.find('input[name="redirect"]'), 1);
                    completeValidation();
                    // jQuery may schedule a Deferred continuation to restore yii.js parameters.
                    for (var i = 0; callbacks.length && i < 5; i++) {
                        callbacks.shift()();
                    }
                    assert.lengthOf(callbacks, 0);

                    assert.deepEqual(otherSubmitted, [{
                        action: '/other',
                        method: 'get',
                        data: [{name: 'redirect', value: 'other'}]
                    }]);
                    assert.strictEqual($otherForm.attr('action'), '/original');
                    assert.strictEqual($otherForm.attr('method'), 'post');
                    assert.lengthOf($otherForm.find('input[name="redirect"]'), 0);
                } finally {
                    $otherForm.remove();
                }
            });

            it('should allow a native retry after an AJAX validation completion throws', function () {
                $form.append('<div class="field-native-email"><input name="email" id="native-email"></div>');
                initForm([{
                    id: 'native-email',
                    input: '#native-email',
                    container: '.field-native-email',
                    enableAjaxValidation: true
                }]);
                $form.one('afterValidate', function () {
                    throw new Error('AJAX validation completion failed');
                });

                var ajaxStub = sinon.stub($, 'ajax');
                try {
                    nativeSubmit($button[0]);
                    assert.isTrue(ajaxStub.calledOnce);
                    assert.throws(function () {
                        ajaxStub.firstCall.args[0].success({});
                    }, /AJAX validation completion failed/);

                    nativeSubmit($alternative[0]);
                    assert.isTrue(ajaxStub.calledTwice);
                    ajaxStub.secondCall.args[0].success({});

                    assert.deepEqual(submitted, [{
                        action: '/preview',
                        method: 'post',
                        data: [{name: 'email', value: ''}, {name: 'other', value: 'preview'}]
                    }]);
                } finally {
                    ajaxStub.restore();
                }
            });

            it('should restore native form overrides and allow a retry after validated replay throws', function () {
                initForm();
                $form.attr({action: '/save/123', target: ''});
                $button.attr('formtarget', 'preview');
                $form.one('beforeSubmit', function () {
                    throw new Error('beforeSubmit failed');
                });

                nativeSubmit($button[0]);
                assert.throws(completeValidation, /beforeSubmit failed/);
                assert.strictEqual($form.attr('action'), '/save/123');
                assert.strictEqual($form.attr('method'), 'post');
                assert.strictEqual($form.attr('target'), '');

                nativeSubmit($alternative[0]);
                completeValidation();
                assert.deepEqual(submitted, [{
                    action: '/preview',
                    method: 'post',
                    data: [{name: 'other', value: 'preview'}]
                }]);
            });
        });

        it('should encode an external submitter name and value in AJAX validation', function () {
            $form.append('<div class="field-native-email"><input name="email" id="native-email"></div>');
            $button.attr({name: 'op&key', value: 'a=b+c'});
            initForm([{
                id: 'native-email',
                input: '#native-email',
                container: '.field-native-email',
                enableAjaxValidation: true
            }]);
            var ajaxStub = sinon.stub($, 'ajax');
            try {
                nativeSubmit($button[0]);
                assert.isTrue(ajaxStub.calledOnce);
                var options = ajaxStub.firstCall.args[0];
                assert.include(options.data, '&op%26key=a%3Db%2Bc');
                options.error();

                $form.trigger('submit');
                assert.isTrue(ajaxStub.calledTwice);
                var nextOptions = ajaxStub.secondCall.args[0];
                assert.notInclude(nextOptions.data, 'op%26key');
                assert.notInclude(nextOptions.data, 'op&key');
                nextOptions.error();
            } finally {
                ajaxStub.restore();
            }
        });
    });

    describe('submission through yii.js while a validation triggered by a change is pending', function () {
        var original = {method: 'post', params: 0};
        var windowSetTimeoutStub;
        var ajaxStub;
        var requests;
        var submitted;
        var $form;

        function fakeAjax(options) {
            var request = {
                jqXHR: {
                    getResponseHeader: function () {
                        return null;
                    },
                    abort: function () {
                    }
                },
                respond: function (response) {
                    options.success(response);
                    options.complete(this.jqXHR, 'success');
                },
                fail: function () {
                    options.error(this.jqXHR, 'error');
                    options.complete(this.jqXHR, 'error');
                }
            };
            requests.push(request);
            options.beforeSend(request.jqXHR, options);
        }

        function formState() {
            return {method: $form.prop('method'), params: $form.find('input[name="redirect"]').length};
        }

        function submitThroughYii(buttonData) {
            $form = $(
                '<form method="post" action="/save">' +
                '<div class="field-email"><input id="email" name="email"><div class="help-block"></div></div>' +
                '<button type="submit"></button>' +
                '</form>'
            ).appendTo('body');
            $form.find('button').attr(buttonData);
            $form.yiiActiveForm([{
                id: 'email',
                input: '#email',
                container: '.field-email',
                enableAjaxValidation: true
            }]).on('submit', function (event) {
                if ($form.data('yiiActiveForm').validated) {
                    submitted.push(formState());
                }
                event.preventDefault();
            });

            $form.find('#email').val('user@example.com').trigger('change');
            window.yii.handleAction($form.find('button'));
        }

        beforeEach(function () {
            requests = [];
            submitted = [];
            windowSetTimeoutStub = sinon.stub(window, 'setTimeout', function (callback) {
                callback();
            });
            ajaxStub = sinon.stub($, 'ajax', fakeAjax);
        });

        afterEach(function () {
            windowSetTimeoutStub.restore();
            ajaxStub.restore();
            $form.remove();
        });

        var buttons = {
            'data-params': {
                data: {'data-method': 'post', 'data-params': '{"redirect":"index"}'},
                applied: {method: 'post', params: 1}
            },
            'data-method': {
                data: {'data-method': 'get'},
                applied: {method: 'get', params: 0}
            }
        };

        Object.keys(buttons).forEach(function (name) {
            var button = buttons[name];

            it('should keep the ' + name + ' of the clicked button until the validated form is submitted', function () {
                submitThroughYii(button.data);

                assert.strictEqual(
                    requests.length,
                    2,
                    'The change and the submission must each send a validation request.'
                );

                requests[0].respond({});

                assert.deepEqual(
                    formState(),
                    button.applied,
                    'The response to the change validation must not undo the form changes made by yii.js.'
                );

                requests[1].respond({});

                assert.deepEqual(
                    submitted,
                    [button.applied],
                    'The validated form must be submitted once with the form changes made by yii.js.'
                );
                assert.deepEqual(formState(), original, 'The form must be restored after the submission.');
                assert.isUndefined(
                    $form.data('yiiSubmitFinalizePromise'),
                    'The submission promise must be resolved after the submission.'
                );
            });
        });

        it('should keep the changes made by yii.js when the validation request of the change fails', function () {
            var applied = {method: 'get', params: 1};
            submitThroughYii({'data-method': 'get', 'data-params': '{"redirect":"index"}'});

            requests[0].fail();

            assert.deepEqual(
                formState(),
                applied,
                'A failed change validation must not undo the form changes made by yii.js.'
            );
            assert.isTrue(
                $form.data('yiiActiveForm').submitting,
                'A failed change validation must not end the submission in progress.'
            );

            requests[1].respond({});

            assert.deepEqual(
                submitted,
                [applied],
                'The validated form must be submitted once with the form changes made by yii.js.'
            );
            assert.deepEqual(formState(), original, 'The form must be restored after the submission.');
        });

        it('should restore the form once the submission fails validation', function () {
            submitThroughYii({'data-method': 'get', 'data-params': '{"redirect":"index"}'});

            requests[0].respond({});

            assert.deepEqual(
                formState(),
                {method: 'get', params: 1},
                'The response to the change validation must not undo the form changes made by yii.js.'
            );

            requests[1].respond({email: ['Email is already taken.']});

            assert.deepEqual(submitted, [], 'An invalid form must not be submitted.');
            assert.deepEqual(formState(), original, 'The form must be restored once validation fails.');
            assert.isUndefined(
                $form.data('yiiSubmitFinalizePromise'),
                'The submission promise must be resolved once validation fails.'
            );
        });
    });
});
