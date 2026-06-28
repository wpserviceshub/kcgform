(function($) {
    "use strict";
    $(document).ready(function($) {
        // KCG form submit
        $(document).on('click', '.kcgform-submit-button', function(e){
            e.preventDefault();
            $(this).attr('disabled', true);
            var site_key = $(this).data('sitekey');
            var form = $(this).closest('.kcgform-form');
            var captcha_status = form.find('input[name="kcgform-captcha-enable"]').val();
            var checkValidation = false;

            form.find('.succes-message').remove();
            var validation = $(form).validate();

            // if(captcha_type == 'captcha-2'){
            //     grecaptcha.execute();
            // }

			
            kcgformValidationRules(form);
			
            if ($(form).valid()) {
                if(captcha_status == 'yes') {
                    var captcha_type = form.find('input[name="kcgform-captcha-type"]').val();
                    if(captcha_type == 'captcha-3'){
                        var form_actions = form.find('input[name="kcgform_recaptcha_action"]').val();
                        var form_gcaptch_token = form.find('input[name="recaptcha_token"]').val();
                        var processing = form.find('input[name="kcgform-processing-text"]').val();
                        grecaptcha.ready(function() {
                            grecaptcha.execute(site_key , {action: form_actions}).then(function(token) {
    //                             console.log(token);
                                form.find('.kcgform-captcha-response').val(token);
                                $.ajax({
                                    url  : object_kcgform.siteurl, 
                                    type: 'POST',
                                    data: {
                                        action: 'kcgform_verify_recaptcha',
                                        token: token
                                    },
                                    beforeSend: function(xhr) {
                                        form.find('.kcgform-submit').append('<div class="kcgform-processing-text">'+processing+'</div>'); // change the button text, you can also add a preloader image
                                    },
                                    success: function(response) {
                                        if (response.score >= 0.5) {
                                            // console.log(response.score);
                                            checkValidation = true;
                                            kcgform_submition_process(checkValidation, form);
                                        } else {
                                            // $('.captch-error').show();
                                            form.find('.kcgform-submit').append('<label class="error">Please check the recaptcha.</label>');
                                            form.find('.kcgform-submit-button').attr('disabled', false);
                                        }
                                    },
                                    error: function(error) {
                                        // $('.captch-error').show();
                                        form.find('.kcgform-submit').append('<label class="error">Please check the recaptcha.</label>');
                                    }
                                });
                            });
                        });
                    } else {
                        var recaptcha = form.find('textarea[name="g-recaptcha-response"]').val();
                        if(recaptcha == ''){
                            form.find('.kcgform-submit-button').attr('disabled', false);
                            form.find('textarea[name="g-recaptcha-response"]').closest('.kcgform-field-wrapper').append('<label class="error">Please check the recaptcha.</label>');
                            checkValidation = false;
                        } else {
                            form.find('textarea[name="g-recaptcha-response"]').closest('.kcgform-field-wrapper').find('.error').remove();
                            checkValidation = true;
                        }
                        kcgform_submition_process(checkValidation, form);
                    }
                } else {
                    checkValidation = true;
                    kcgform_submition_process(checkValidation, form);
                }
				
            } else {
                form.find('.kcgform-submit-button').attr('disabled', false);
                form.find('.kcgform-processing-text').remove();
            }
        });
        
        // KCG FORM SUBMIT
        function kcgform_submition_process(checkValidation, form){
            if(checkValidation === true) {
                var timinng = form.find('.kcgform-submit-button').data('success-time');
                var subText = form.find('.kcgform-submit-button').data('submit-text');
                var formID = form.find('input[name="kcgform-id"]').val();
                var pageID = form.find('input[name="kcgform-page-id"]').val();
                var source = form.find('input[name="kcgform-source-url"]').val();
                var $formwrapp = form.find('.kcgform-submit-button').closest('.kcgform-form');
                var formData = new FormData(form[0]);
                formData.append('action', 'kcgform_submission_callback_function');
                formData.append('nonce', object_kcgform.nonce);
                formData.append('pageid', pageID);
                formData.append('source', source);
                $.ajax({
                    type       : 'POST',
                    dataType   : 'json',
                    url        : object_kcgform.siteurl,
                    data       : formData,
                    cache      : false,
                    contentType: false,
                    processData: false,
                }).done(function(response) {
                    // console.log(response);
                    var confirmation = response['data'];
                    if(confirmation['status'] == true) {
                        // validation.resetForm();
                        form.trigger('reset');
                        if(form.find('.g-recaptcha').length > 0) {
                            grecaptcha.reset();
                        }
                        if(confirmation['type'] == 'message') {
                            form.find('.kcgform-submit').append('<div class="succes-message">'+confirmation['message']+'</div>');
                            if( confirmation['download-file'] != '' && confirmation['download-file'] != 'undefined' ) {
                                kcgform_download_file(confirmation['download-file'], '');
                            }
                            setTimeout(function() {
                                form.find('.succes-message').remove();
                            }, timinng);
                            $(document).trigger('KCGFormCustomEvent', [{'form_id': atob(formID), 'form_wrapper': $formwrapp}]);
                        } else {
                            window.location.replace(confirmation['message']);
                        }
                    } else {
                        form.find('.kcgform-submit').append('<div class="succes-message">'+confirmation['message']+'</div>');
                    }
                    form.find('.kcgform-submit-button').attr('disabled', false);
                    form.find('.kcgform-processing-text').remove();
                }).fail(function(response) {
                    console.log(response);
                    form.find('.kcgform-submit-button').attr('disabled', false);
                    form.find('.kcgform-processing-text').remove();
                });
            }
        }

        
        // KCG custom button submission
        if($('.kcgform-custom-button-submission').length > 0) {
            $(document).on('click', '.kcgform-custom-button-submission', function(e){
                e.preventDefault();
                $(this).attr('disabled', true);
                var form = $(this).closest('.kcgform-form');
                var captcha_type = form.find('input[name="kcgform-captcha-type"]').val();
                var captcha_status = form.find('input[name="kcgform-captcha-enable"]').val();
                form.find('.succes-message').remove();
                var validation = $(form).validate();
                var checkValidation = false;;

                if($(this).closest('.kcgform-submit-button-wrappers').hasClass('kcgform-custom-button-enable')) {
                    var customBtn = true;
                } else {
                    var customBtn = false;
                }
                kcgformValidationRules(form);
                if ($(form).valid()) {
                    if(captcha_status == 'yes') {
                        var captcha_type = form.find('input[name="kcgform-captcha-type"]').val();
                        if(captcha_type == 'captcha-3'){
                            var form_actions = form.find('input[name="kcgform_recaptcha_action"]').val();
                            var form_gcaptch_token = form.find('input[name="recaptcha_token"]').val();
                            var processing = form.find('input[name="kcgform-processing-text"]').val();
                            grecaptcha.ready(function() {
                                grecaptcha.execute(site_key , {action: form_actions}).then(function(token) {
                                    // console.log(token);
                                    form.find('.kcgform-captcha-response').val(token);
                                    $.ajax({
                                        url  : object_kcgform.siteurl, 
                                        type: 'POST',
                                        data: {
                                            action: 'kcgform_verify_recaptcha',
                                            token: token
                                        },
                                        beforeSend: function(xhr) {
                                            form.find('.kcgform-submit').append('<div class="kcgform-processing-text">'+processing+'</div>'); // change the button text, you can also add a preloader image
                                        },
                                        success: function(response) {
                                            if (response.score >= 0.5) {
                                                // console.log(response.score);
                                                checkValidation = true;
                                                kcgform_submition_process(checkValidation, form);
                                            } else {
                                                // $('.captch-error').show();
                                                form.find('.kcgform-submit').append('<label class="error">Please check the recaptcha.</label>');
                                                form.find('.kcgform-submit-button').attr('disabled', false);
                                            }
                                        },
                                        error: function(error) {
                                            // $('.captch-error').show();
                                            form.find('.kcgform-submit').append('<label class="error">Please check the recaptcha.</label>');
                                        }
                                    });
                                });
                            });
                        } else {
                            var recaptcha = form.find('textarea[name="g-recaptcha-response"]').val();
                            if(recaptcha == ''){
                                form.find('.kcgform-submit-button').attr('disabled', false);
                                form.find('textarea[name="g-recaptcha-response"]').closest('.kcgform-field-wrapper').append('<label class="error">Please check the recaptcha.</label>');
                                checkValidation = false;
                            } else {
                                form.find('textarea[name="g-recaptcha-response"]').closest('.kcgform-field-wrapper').find('.error').remove();
                                checkValidation = true;
                            }
                            kcgform_submition_process(checkValidation, form);
                        }
                    } else {
                        checkValidation = true;
                        kcgform_submition_process(checkValidation, form);
                    }
    				
                } else {
                    form.find('.kcgform-submit-button').attr('disabled', false);
                    form.find('.kcgform-processing-text').remove();
                }
            });
        }
      
        // KCG download file function
        function kcgform_download_file(fileUrl, fileName) {
            var a = document.createElement('a');
            a.href = fileUrl;
            a.setAttribute('download', fileName);
            a.click();
        }

        if($('.kcgform-phone-with-country-code-flag').length > 0) {
            $('.kcgform-phone-with-country-code-flag').intlTelInput({
                allowDropdown: true,
                formatOnDisplay: true,
                dropdownContainer: null,
                initialCountry: 'auto',
                geoIpLookup: function(success) {
                  // Get your api-key at https://ipdata.co/
                  fetch('https://api.ipdata.co/?api-key=e63d5e205fa0a86b183e9ece008be5dc85c9ca7d7996d75ff0e7c8cc')
                    .then(function(response) {
                        if (!response.ok) return success('');
                        return response.json();
                    })
                    .then(function(ipdata) {
                        // console.log(ipdata);
                        // console.log(ipdata.calling_code);
                        // $('.kcgform-phone-with-country-code-flag').val(ipdata.calling_code);
                        success(ipdata.country_code);
                    });
                },
                utilsScript: object_kcgform.pluginroot+'assets/js/utils.js',
            });
        }

        // KCG FORM CHECK IS EMAIL
        function isEmailValidation(email) {
          var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{2,4})+$/;
          return regex.test(email);
        }

        // KCG FORM VALIDATION RULES
        function kcgformValidationRules(form){

            // TEXT FIELD VALIDATE
            if($(form).find('input[type="text"]').length > 0) {
                var formTextErrorMess = "Please complete this field"; 
                if(form.hasClass('kcg-guide-cta-form')) {
                    formTextErrorMess = "Please enter your name";
                }
                $(form).find('input[type="text"]').each(function() {
                    $(this).rules('add', {
                        required: true,
                        messages: {
                            required: formTextErrorMess
                        }
                    });
                });
            }

            // TEXTAREA VALIDATE
            if($(form).find('textarea').length > 0) {
                $(form).find('textarea').each(function() {
                    $(this).rules('add', {
                        required: true,
                        messages: {
                            required: "Please complete this field"
                        }
                    });
                });
            }

            // PHONE VALIDATE
            if($(form).find('input[type="tel"]').length > 0) {
                $(form).find('input[type="tel"]').rules('add', {
                    // required: true,
                    digits: true,
                    minlength: 8,
                    maxlength: 14,
                });
            }

            // URL VALIDATE
            if($(form).find('input[type="url"]').length > 0) {
                $(form).find('input[type="url"]').rules('add', {
                    url: true
                });
            }

            // EMAIL VALIDATE
            if($(form).find('input[type="email"]').length > 0) {
                var unique = $(form).find('input[type="email"]').data('unique');
                var formID = $(form).find('input[name="kcgform-id"]').val();
                var fieldID = $(form).find('input[type="email"]').closest('.kcgform-field-wrapper').data('field-id');

 
                if(form.hasClass('kcg-guide-cta-form')) {
                    $(form).find('input[type="email"]').rules('add', {
                        email: true,
                        emailExt: true,
                        emailDuplicateVal: true,
                        emailValidateDomain: true,
                        messages: {      // Add this messages object
                            required: "Please enter your email",
                            email: "Please enter a valid email address"
                        }
                    });
                } else {
                    $(form).find('input[type="email"]').rules('add', {
                        email: true,
                        emailExt: true,
                        emailDuplicateVal: true,
                        emailValidateDomain: true,
                        messages: {      // Add this messages object
                            required: "Please complete this field",
                            email: "Please enter a valid email address"
                        }
                    });
                }

                $.validator.addMethod('emailExt', function(value, element, param) {
                    if(element.getAttribute('required') == true || value != '') {
                        return value.match(/^([a-z\d!#$%&'*+\-\/=?^_`{|}~\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]+(\.[a-z\d!#$%&'*+\-\/=?^_`{|}~\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]+)*|"((([ \t]*\r\n)?[ \t]+)?([\x01-\x08\x0b\x0c\x0e-\x1f\x7f\x21\x23-\x5b\x5d-\x7e\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]|\\[\x01-\x09\x0b\x0c\x0d-\x7f\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]))*(([ \t]*\r\n)?[ \t]+)?")@(([a-z\d\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]|[a-z\d\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF][a-z\d\-._~\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]*[a-z\d\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])\.)+([a-z\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]|[a-z\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF][a-z\d\-._~\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]*[a-z\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])\.?$/i);
                    } else {
                        return true;
                    }
                }, 'Please enter a valid email address.');

                $.validator.addMethod('emailValidateDomain', function(value, element, param) {
                    let status = true;
                    let exclude_ext = element.closest('.kcgform-field-wrapper').querySelector('input[name="kcgform-email-domain-validation"]').value;
                    let valStatus = element.getAttribute('data-validate-domain');
                    if( (exclude_ext != '') && (valStatus == 'true') ) {
                        const domArray = exclude_ext.split(',');
                        if(value != '') {
                            let valArray = value.split('@');
                            if( $.inArray(valArray[1], domArray) > -1 ) {
                                status = false;
                            }
                        }
                    }
                    return status;
                }, 'This email is not supported. Please use a business email.');
                
                $.validator.addMethod('emailDuplicateVal', function (value, element) {
                    let matches = true;
                    if(unique === true) {
                        $.ajax({
                            type: 'POST',
                            async: false,
                            url: object_kcgform.siteurl,
                            data: {
                                action: 'kcgform_duplicate_email_check',
                                nonce: object_kcgform.nonce,
                                'kcgform-id' : formID,
                                'email-address' : value,
                            }
                        }).done(function(response) {
                            // console.log(response);
                            if(response['status'] === true) {
                                matches = false;
                            } else {
                                matches = true;
                            }
                        }).fail(function(response) {
                            console.log(response); 
                        });
                    }
                    return matches;
                }, 'You already used this email.');
                
            }

            // FILE VALIDATE
            if($(form).find('input[type="file"]').length > 0) {
                var fileLimit = $(form).find('input[type="file"]').data('file-size');
                var fileType = $(form).find('input[type="file"]').data('file-type');
                if(fileType == '') {
                    fileType = 'pdf';
                }
                var mxLimit = 1000 * (1024 * fileLimit);
                var errorFileSize = 'File size not more then '+fileLimit+'MB';

                $(form).find('input[type="file"]').rules('add', {
                    extension: fileType,
                    filesize: mxLimit,
                });

                $.validator.addMethod('extension', function (value, element, param) {
                    param = typeof param === 'string' ? param.replace(/,/g, '|') : 'gif|png|jpg|doc|docx|pdf|zip|rar';
                    return this.optional(element) || value.match(new RegExp(".(" + param + ")$", "i"));
                }, 'Only '+fileType+' file allowed to upload.');

                $.validator.addMethod('filesize', function (value, element, arg) {
                    var fileData = element.files[0];
                    if( (value == '') || (fileData['size'] < arg) ) {
                        return true;
                    } else {
                        return false;
                    }
                }, errorFileSize);
            }
        }
        

    });

    
}(jQuery));