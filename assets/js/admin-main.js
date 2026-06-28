(function($) {
    "use strict";
    $(document).ready(function($) {
        // FORM BUILD SORTABLE AND DRAG AND DROP        
        if($('.kcgform-fields-area').length > 0) {
            $('.kcgform-fields-area').sortable().droppable();

            $('.kcgform-field-drop-label').draggable({
                connectToSortable: '.kcgform-fields-area',
                pullPlaceholder: false,
                opacity: 0.7,
                helper: 'clone',
                revert: 'invalid',
                cursor: 'move',
                start: function() {
                    var inputType = $(this).data('field');
                    var fieldID = kcgform_get_field_id($('.kcgform-fields-area .kcgform-field-wrapper'));
                    if(inputType) {
                        $.ajax({
                            type: 'POST',
                            url: object_kcgform.siteurl,
                            data: {
                                action: 'kcgform_add_field_init',
                                nonce: object_kcgform.nonce,
                                'input-type' : inputType,
                                'field-id' : fieldID,
                            }
                        }).done(function(response) {
                            // console.log(response);
                            setTimeout(function() {
                                $('.kcgform-fields-area').find('.kcgform-field-drop-label[data-field="'+inputType+'"]').replaceWith(response['html']);
                            }, 50);
                            if($('.kcgform-fields-area .kcgform-field-wrapper').length > 0 ) {
                                $('.kcgform-create-button').attr('disabled', false);
                            }
                            setTimeout(function() {
                                if(inputType == 'recaptcha' && $('.kcgform-fields-area').find('.kcgform-field-wrapper[data-type="recaptcha"]').length > 1) {
                                    $('.kcgform-fields-area').find('.kcgform-field-wrapper[data-id="'+parseInt(fieldID+1)+'"]').remove();
                                }
                                if(inputType == 'recaptcha') {
                                    var siteKey = $('.kcgform-fields-area').find('.kcgform-field-wrapper[data-type="recaptcha"]').find('.g-recaptcha').data('sitekey');
                                    if(siteKey != '') {
                                        grecaptcha.render('kcgform-g-recaptcha', {
                                            'sitekey' : siteKey
                                        });
                                    }
                                }
                            }, 100);
                        }).fail(function(response) {
                            console.log(response); 
                        });
                    }
                },
            }).disableSelection();
        }

        // KCG form Entry view dropdown
        $(document).on('change', '.kcgform-heading-wrapper select[name="kcgform-form-entry"]', function(e){
            e.preventDefault();
            if($(this).val() != null && $(this).val() != undefined) {
                window.location.href = $(this).val();
            }
        });


        // NOTIFICATION TOGGLER
        $(document).on('click', '.kcgform-notification-settings-tab-content h3', function(){
            if($(this).closest('.kcgform-notification-settings-tab-content').hasClass('active')) {
                $(this).closest('.kcgform-notification-settings-tab-content').removeClass('active').find('.kcgform-notification-setitngs-contents-wrapper').slideUp();
            } else {
                $(this).closest('.kcgform-notification-settings-tab-content').addClass('active').find('.kcgform-notification-setitngs-contents-wrapper').slideDown();
            }
        });

        // UPLOAD ATTACHMENT FOR CONFIRMATION
        $(document).on('click', '.kcgform-upload-confirm-attachment', function(e){
            e.preventDefault();
            var upload = wp.media({
                title:'Choose File', //Title for Media Box
                multiple:false //For limiting multiple image
            })
            .on('select', function(){
                var select = upload.state().get('selection');
                var attach = select.first().toJSON();
                // console.log(attach.id);
                // console.log(attach.url);
                if(attach.id != '' && attach.id != null) {
                    $('input[name="kcgform-confirmation-download-file"]').val(attach.id);   
                    $('.kcgform-confirmation-attachment-preview').addClass('active');
                }
            })
            .open();
        });

        // REMOVE CONFIRMATION ATTACHMENT FILE
        $(document).on('click', '.kcgform-remove-attachment-confirm', function(e){
            e.preventDefault();
            $(this).closest('.kcgform-settings-field-wrapper').find('input[name="kcgform-confirmation-download-file"]').val('');
            $(this).closest('.kcgform-confirmation-attachment-preview').removeClass('active');
        });


        // OPEN PREDEFINE CLASS LIST
        $(document).on('click', '.kcgform-predefine-layout', function(e){
            e.preventDefault();
            if($(this).closest('.kcgform-layout-wrapper').find('.kcgform-layout-class').hasClass('active')){
                $(this).closest('.kcgform-layout-wrapper').find('.kcgform-layout-class').removeClass('active');
            } else {
                $(this).closest('.kcgform-layout-wrapper').find('.kcgform-layout-class').addClass('active');
            }
        });


        // ADD PREDEFINE CLASS
        $(document).on('click', '.kcgform-layout-item span', function(e){
            e.preventDefault();
            var layout = $(this).data('classes');
            if(layout) {
                $(this).closest('.kcgform-layout-wrapper').find('.kcgform-layout-class').removeClass('active');
                $(this).closest('.kcgform-layout-wrapper').find('input[name="kcgform-field-class"]').val(layout);
            }
        });


        // CREATE KCG FORM
        $(document).on('click', '.kcgform-create-button', function(){
            $(this).attr('disabled', true);
            var name = $(this).closest('form').find('input[name="kcgform-form-title"]').val();
            if(name == '') {
                alert('Please add form name.');
                $('.kcgform-create-button').attr('disabled', false);
                return false;
            }
            var kcgFields = [];
            $(this).closest('form').find('.kcgform-field-wrapper').each(function(){
                var fieldID = $(this).data('id');
                var fieldType = $(this).data('type');
                var fClassStatus = false;
                if($(this).find('.kcgform-required-set').prop('checked') == true){
                    var fieldRequired = $(this).find('.kcgform-required-set').val();
                } else {
                    var fieldRequired = '';
                }
                if(fieldType == 'dropdown') {
                    var fieldValue = $(this).find('.kcgform-field-input').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    var dropDowns = [];
                    var options = $(this).find('select.kcgform-field-input option');
                    for(var i = 0; i < options.length; i++) {
                        var optLabel = options[i].text;
                        var optValue = options[i].value;
                        dropDowns.push({'option-text' : optLabel, 'option-value' : optValue});
                    }
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : fieldValue, 'dropdowns' : dropDowns, 'field-label' : fieldLabel, 'field-placeholder' : fieldPlaceholder, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else if(fieldType == 'checkbox'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var checkBoxes = [];
                    var defaultCheck = [];
                    var checkbox = $(this).find('.kcgform-field-area .kcgform-checkbox-wrapper');
                    checkbox.each(function(){
                        var checktLabel = $(this).find('label').text();
                        var checkValue = $(this).find('.kcgform-field-input').val();
                        if($(this).find('.kcgform-field-input').prop('checked') == true){
                            defaultCheck.push({'check-label' : checktLabel, 'check-value' : checkValue});
                        }
                        checkBoxes.push({'check-label' : checktLabel, 'check-value' : checkValue});
                    });
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : defaultCheck, 'choices' : checkBoxes, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired});
                } else if(fieldType == 'radiobuttons'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var radioButtons = [];
                    var defaultRadio = '';
                    var radioBoxs = $(this).find('.kcgform-field-area .kcgform-radio-wrapper');
                    radioBoxs.each(function(){
                        var radioLabel = $(this).find('label').text();
                        var radioValue = $(this).find('.kcgform-field-input').val();
                        if($(this).find('.kcgform-field-input').prop('checked') == true){
                            defaultRadio = radioValue;
                        }
                        radioButtons.push({'radio-label' : radioLabel, 'radio-value' : radioValue});
                    });
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : defaultRadio, 'options' : radioButtons, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired});
                } else if(fieldType == 'kcgform-name'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fNameLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-fname-label"]').val();
                    var lNameLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-lname-label"]').val();
                    var fullNameLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-full-name-label"]').val();
                    var fNamePlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-fname-placeholder"]').val();
                    var lNamePlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-lname-placeholder"]').val();
                    var fullNamePlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-full-name-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'field-label' : fieldLabel, 'field-fname-label' : fNameLabel, 'field-fname-placeholder' : fNamePlaceholder, 'field-lname-placeholder' : lNamePlaceholder, 'field-full-name-placeholder' : fullNamePlaceholder, 'field-lname-label' : lNameLabel, 'field-full-name-label' : fullNameLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired});
                } else if(fieldType == 'file'){
                    var fileLimit = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-file-size"]').val();
                    var fileType = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-file-type"]').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'file-size' : fileLimit, 'file-type' : fileType, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else if(fieldType == 'textarea'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-placeholder' : fieldPlaceholder, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else if(fieldType == 'recaptcha'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass });
                } else if(fieldType == 'email'){
                    var fieldValue = $(this).find('.kcgform-field-input').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    var excludeDomain = $(this).find('.kcgform-inner-wrapper textarea[name="kcgform-email-exclude-domain"]').val();
					if($(this).find('.kcgform-inner-wrapper input[name="kcgform-email-noduplicate"]').prop('checked') == true){
						var noduplicate = $(this).find('.kcgform-inner-wrapper input[name="kcgform-email-noduplicate"]').val();
					} else {
						var noduplicate = 'no';
					}
                    if($(this).find('.kcgform-inner-wrapper input[name="kcgform-validate-domain"]').prop('checked') == true){
                        var validDomain = $(this).find('.kcgform-inner-wrapper input[name="kcgform-validate-domain"]').val();
                    } else {
                        var validDomain = 'no';
                    }
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : fieldValue, 'field-label' : fieldLabel, 'field-placeholder' : fieldPlaceholder, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'email-noduplicate' : noduplicate, 'validate-domain' : validDomain, 'excludes-domain' : excludeDomain, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else {
                    var fieldValue = $(this).find('.kcgform-field-input').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : fieldValue, 'field-label' : fieldLabel, 'field-placeholder' : fieldPlaceholder, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                }
                
            });

            var kcgformData = {
                'name' : name,
                'form-fields' : kcgFields,
            };
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_create_form',
                    nonce: object_kcgform.nonce,
                    'form-data' : kcgformData,
                }
            }).done(function(response) {
                // console.log(response);
                if(response['status'] == true) {
                    window.location.replace(response['redirect']);
                } else {
                    alert(response['status']);
                }
                $('.kcgform-create-button').attr('disabled', false);
            }).fail(function(response) {
                $('.kcgform-create-button').attr('disabled', false);
                console.log(response); 
            });
        });

        // UPDATE FORM
        $(document).on('click', '.kcgform-update-button', function(){
            $(this).attr('disabled', true);
            var name = $(this).closest('form').find('input[name="kcgform-form-title"]').val();
            var formID = $(this).closest('form').find('input[name="kcgform-id"]').val();
            if(name == '') {
                alert('Please add form name.');
                $('.kcgform-update-button').attr('disabled', false);
                return false;
            }
            var kcgFields = [];
            $(this).closest('form').find('.kcgform-field-wrapper').each(function(){
                var fieldID = $(this).data('id');
                var fieldType = $(this).data('type');
                var fClassStatus = false;
                if($(this).find('.kcgform-required-set').prop('checked') == true){
                    var fieldRequired = $(this).find('.kcgform-required-set').val();
                } else {
                    var fieldRequired = '';
                }
                if(fieldType == 'dropdown') {
                    var fieldValue = $(this).find('.kcgform-field-input').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    var dropDowns = [];
                    var options = $(this).find('select.kcgform-field-input option');
                    for(var i = 0; i < options.length; i++) {
                        var optLabel = options[i].text;
                        var optValue = options[i].value;
                        dropDowns.push({'option-text' : optLabel, 'option-value' : optValue});
                    }

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : fieldValue, 'dropdowns' : dropDowns, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-placeholder' : fieldPlaceholder, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else if(fieldType == 'checkbox'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var checkBoxes = [];
                    var defaultCheck = [];
                    $(this).find('.kcgform-checkbox-wrapper').each(function(){
                        var checktLabel = $(this).find('label').text();
                        var checkValue = $(this).find('.kcgform-field-input').val();
                        if(checkValue != '' && checkValue != null) {
                            if($(this).find('.kcgform-field-input').prop('checked') == true){
                                defaultCheck.push({'check-label' : checktLabel, 'check-value' : checkValue});
                            }
                            checkBoxes.push({'check-label' : checktLabel, 'check-value' : checkValue});
                        }
                    });

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : defaultCheck, 'choices' : checkBoxes, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired});
                } else if(fieldType == 'radiobuttons'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var radioButtons = [];
                    var defaultRadio = '';
                    var radioBoxs = $(this).find('.kcgform-field-area .kcgform-radio-wrapper');
                    radioBoxs.each(function(){
                        var radioLabel = $(this).find('label').text();
                        var radioValue = $(this).find('.kcgform-field-input').val();
                        if(radioValue != '' && radioValue != null) {
                            if($(this).find('.kcgform-field-input').prop('checked') == true){
                                defaultRadio = radioValue;
                            }
                            radioButtons.push({'radio-label' : radioLabel, 'radio-value' : radioValue});
                        }
                    });

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : defaultRadio, 'options' : radioButtons, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired});
                } else if(fieldType == 'kcgform-name'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fNameLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-fname-label"]').val();
                    var lNameLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-lname-label"]').val();
                    var fullNameLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-full-name-label"]').val();
                    var fNamePlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-fname-placeholder"]').val();
                    var lNamePlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-lname-placeholder"]').val();
                    var fullNamePlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-full-name-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'field-label' : fieldLabel, 'field-fname-label' : fNameLabel, 'field-fname-placeholder' : fNamePlaceholder, 'field-lname-placeholder' : lNamePlaceholder, 'field-full-name-placeholder' : fullNamePlaceholder, 'field-lname-label' : lNameLabel, 'field-full-name-label' : fullNameLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired});
                } else if(fieldType == 'file'){
                    var fileLimit = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-file-size"]').val();
                    var fileType = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-file-type"]').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'file-size' : fileLimit, 'file-type' : fileType, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else if(fieldType == 'textarea'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-placeholder' : fieldPlaceholder, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else if(fieldType == 'recaptcha'){
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();

                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'field-label' : fieldLabel, 'field-custom-id' : customID, 'field-custom-class' : customClass });
                } else if(fieldType == 'email'){
                    var fieldValue = $(this).find('.kcgform-field-input').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    var excludeDomain = $(this).find('.kcgform-inner-wrapper textarea[name="kcgform-email-exclude-domain"]').val();
					if($(this).find('.kcgform-inner-wrapper input[name="kcgform-email-noduplicate"]').prop('checked') == true){
						var noduplicate = $(this).find('.kcgform-inner-wrapper input[name="kcgform-email-noduplicate"]').val();
					} else {
						var noduplicate = 'no';
					}
                    if($(this).find('.kcgform-inner-wrapper input[name="kcgform-validate-domain"]').prop('checked') == true){
                        var validDomain = $(this).find('.kcgform-inner-wrapper input[name="kcgform-validate-domain"]').val();
                    } else {
                        var validDomain = 'no';
                    }
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : fieldValue, 'field-label' : fieldLabel, 'field-placeholder' : fieldPlaceholder, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'email-noduplicate' : noduplicate, 'validate-domain' : validDomain, 'excludes-domain' : excludeDomain, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                } else {
                    var fieldValue = $(this).find('.kcgform-field-input').val();
                    var fieldLabel = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-label"]').val();
                    var fieldPlaceholder = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-placeholder"]').val();
                    var customID = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-id"]').val();
                    var customClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-class"]').val();
                    var fieldClass = $(this).find('.kcgform-inner-wrapper input[name="kcgform-field-custom-class"]').val();
                    
                    kcgFields.push({'field-id' : fieldID, 'field-type' : fieldType, 'default-value' : fieldValue, 'field-label' : fieldLabel, 'field-placeholder' : fieldPlaceholder, 'field-custom-id' : customID, 'field-custom-class' : customClass, 'field-required' : fieldRequired, 'kcgform-field-custom-class' : fieldClass});
                }
                
            });
			
            var kcgformData = {
                'name' : name,
                'form-fields' : kcgFields,
            };
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_update_form_init',
                    nonce: object_kcgform.nonce,
                    'form-id' : formID,
                    'form-data' : kcgformData,
                }
            }).done(function(response) {
                // console.log(response);
                if(response['status'] == true) {
                    window.location.replace(response['redirect']);
                } else {
                    alert(response['status']);
                    $('.kcgform-update-button').attr('disabled', false);
                }
            }).fail(function(response) {
                console.log(response);
                $('.kcgform-update-button').attr('disabled', false);
            });
        });


        // ADD NEW NOTIFICATION
        $(document).on('click', '.kcgform-new-notification', function(){
            $(this).attr('disabled', true);
            var form_id = $(this).closest('form').find('input[name="kcgform-id"]').val();
            $(this).closest('.kcgform-settings-content-panel').find('.kcgform-notification-settings-tab').addClass('kcgform-loader');
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_add_new_notification_function',
                    nonce: object_kcgform.nonce,
                    'form-id' : form_id,
                }
            }).done(function(response) {
                // console.log(response);
                if(response['html'] != '') {
                    $('.kcgform-notification-settings-tab').append(response['html']);
                    //init quicktags
                    quicktags({id : response['wp-editor-id']});
                    //init tinymce
                    tinymce.execCommand( 'mceAddEditor', true, response['wp-editor-id'] );
                }
                $('.kcgform-new-notification').attr('disabled', false);
                $('.kcgform-new-notification').closest('.kcgform-settings-content-panel').find('.kcgform-notification-settings-tab').removeClass('kcgform-loader');
            }).fail(function(response) {
                console.log(response);
                $('.kcgform-new-notification').attr('disabled', false);
                $('.kcgform-new-notification').closest('.kcgform-settings-content-panel').find('.kcgform-notification-settings-tab').removeClass('kcgform-loader');
            });
        })

        // REMOVE NOTIFICATION
        $(document).on('click', '.kcgform-remove-notification', function(){
            $(this).closest('.kcgform-notification-settings-tab-content').remove();
        });

        // CUSTOM BUTTON ENABLE 
        $(document).on('click', 'input[name="kcgform-custom-button-enable"]', function(){
            if($(this).prop('checked') == true){
                $('.kcgform-custom-button-settings-wrapper').addClass('active');
            } else {
                $('.kcgform-custom-button-settings-wrapper').removeClass('active');
            }
        });

        // DOMAIN VALIDATION ENABLE
        $(document).on('click', 'input[name="kcgform-validate-domain"]', function(){
            if($(this).prop('checked') == true){
                $('.kcgform-validate-domain-wrapper').addClass('active');
            } else {
                $('.kcgform-validate-domain-wrapper').removeClass('active');
            }
        });

        // FORM SETTINGS UPDATE
        $(document).on('click', '.kcgform-settings-update', function(){
            $(this).attr('disabled', true);
            var formID = $(this).closest('form').find('input[name="kcgform-id"]').val();
            var subBtnText = $(this).closest('form').find('input[name="kcgform-submit-button-text"]').val();
            var subBtnClass = $(this).closest('form').find('input[name="kcgform-submit-button-class"]').val();
            var subProcessText = $(this).closest('form').find('input[name="kcgform-submit-processing-text"]').val();
            var formClass = $(this).closest('form').find('input[name="kcgform-form-class"]').val();
            var conType = $(this).closest('form').find('select[name="kcgform-confirmation-type"]').val();
            $(this).closest('form').addClass('kcgform-loader');
            if(conType == 'message') {
                var conMsgID = $(this).closest('form').find('.confirmation-message').attr('id');
                var conMsgCont = tinymce.get(conMsgID).getContent();
                var downFile = $(this).closest('form').find('input[name="kcgform-confirmation-download-file"]').val();
                var conValue = {
                    'confirmations-message' : conMsgCont,
                    'confirmations-download' : downFile,
                }
            } else if(conType == 'page') {
                var conValue = $(this).closest('form').find('select[name="kcgform-confirmation-page"]').val();
            } else {
                var conValue = $(this).closest('form').find('input[name="kcgform-confirmation-custom-url"]').val();
            }
            if(formID == '') {
                alert('Please select form.');
                $('.kcgform-settings-update').attr('disabled', false);
                return false;
            }
            var notifications = [];
            $(this).closest('form').find('.kcgform-notification-settings-tab-content').each(function(){
                var title = $(this).find('.kcgform-notification-title-wrapper h3').text();
                var sendEmailType = $(this).find('.kcgform-sendto-type:checked').val();
                var sendEmail = $(this).find('input[name="kcgform-send-email"]').val();
                var sendField = $(this).find('select[name="kcgform-send-email-field"]').val();
                var emailSubject = $(this).find('input[name="kcgform-email-subject"]').val();
                var fromName = $(this).find('input[name="kcgform-from-name"]').val();
                var fromEmail = $(this).find('input[name="kcgform-from-email"]').val();
                var emailReply = $(this).find('input[name="kcgform-reply-email"]').val();
                var msgID = $(this).find('.notification-editor').attr('id');
                var emailMessage = tinymce.get(msgID).getContent();
                if($(this).find('.kcgform-notification-enable input[type="checkbox"]').prop('checked') == true){
                    var enable = $(this).find('.kcgform-notification-enable input[type="checkbox"]').val();
                } else {
                    var enable = '';
                }
                if($(this).find('input[name="kcgform-form-condition-enable"]').prop('checked') == true){
                    var conditional = $(this).find('input[name="kcgform-form-condition-enable"]').val();
                    var condition_type = $(this).find('select[name="kcgform-notification-conditions"]').val();
                } else {
                    var conditional = 'no';
                    var condition_type = '';
                }
                console.log(condition_type);
                notifications.push({'noditication-title' : title, 'send-email-type' : sendEmailType, 'send-email' : sendEmail, 'send-field-email': sendField, 'email-subject' : emailSubject, 'from-name' : fromName, 'from-email' : fromEmail, 'email-reply' : emailReply, 'email-message' : emailMessage, 'notification-enable' : enable, 'btn-condition-enable' : conditional, 'notification-conditions' : condition_type});
            });

            if($('.kcgform-mailchimp-field-wrapper').length > 0) {
                var mailchimps = [];
				if($(this).closest('form').find('input[name="kcgform-switch-input-field"]').prop('checked') == true){
					var mailchimpStatus = $(this).closest('form').find('input[name="kcgform-switch-input-field"]').val();
					var mailchimpList = $(this).closest('form').find('.kcgform-mailchimp-field-wrapper select[name="kcgform-mailchimp-list"]').val();
					$(this).closest('form').find('.kcgform-mailchimp-field-wrapper .kcgform-settings-field-wrapper').each(function(){
						var mailchimpName = $(this).find('input[name="kcgform-mailchimp-field-name"]').val();
						if(mailchimpName) {
							var mailchimpField = $(this).find('input[name="kcgform-mailchimp-field-name"]').data('field-id');
							mailchimps.push({'mailchimp-field-name' : mailchimpName, 'field-id' : mailchimpField});
						}
					});
				} else {
					var mailchimpStatus = 'no';
                	var mailchimpList = '';
				}
            } else {
				var mailchimpStatus = 'no';
                var mailchimpList = '';
                var mailchimps = [];
            }

            var customButton = [];
            if($(this).closest('form').find('input[name="kcgform-custom-button-enable"]').prop('checked') == true){
                var customBtnStatus = $(this).closest('form').find('input[name="kcgform-custom-button-enable"]:checked').val();
                var customBtnLabel = $(this).closest('form').find('input[name="kcgform-custom-button-label"]').val();
                var customBtnClass = $(this).closest('form').find('input[name="kcgform-custom-button-class"]').val();
                var customBtnRedirect = $(this).closest('form').find('input[name="kcgform-custom-button-redirect"]').val();
                customButton.push({'custom-button-status' : customBtnStatus, 'custom-button-label' : customBtnLabel, 'custom-button-class' : customBtnClass, 'custom-button-redirect' : customBtnRedirect});
            }
            var settings = {
                'submit-button-text' : subBtnText,
                'submit-button-class' : subBtnClass,
                'submit-processing-text' : subProcessText,
                'form-class' : formClass,
                'custom-button-settings': customButton,
            };
            var confirmations = {
                'confirmation-type' : conType,
                'confirmation-value' : conValue,
            };
            var mailchimpsData = {
				'mailchimp-enable' : mailchimpStatus,
                'mailchimp-list' : mailchimpList,
                'mailchimps-data' : mailchimps,
            }
            var kcgSettings = {
                'settings' : settings,
                'notifications' : notifications,
                'confirmations' : confirmations,
                'mailchimps' : mailchimpsData,
            };
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_update_form_settings',
                    nonce: object_kcgform.nonce,
                    'form-id' : formID,
                    'form-settings' : kcgSettings,
                }
            }).done(function(response) {
                // console.log(response);
                $('.kcgform-settings-update').attr('disabled', false);
                $(this).closest('form').removeClass('kcgform-loader');
                if(response['status'] == true) {
                    // tinyMCE.init({
                    //     selector: '.wp-editor-area',
                    //     mode : 'none'
                    // });
                    window.location.replace(response['redirect']);
                } else {
                    alert(response['status']);
                }
            }).fail(function(response) {
                console.log(response);
                $('.kcgform-settings-update').attr('disabled', false);
                $(this).closest('form').removeClass('kcgform-loader');
            });
        });

        // RECAPTCHA INTEGRATION
        $(document).on('click', '.kcgform-captcha-integration', function(){
            $(this).attr('disabled', true);
            let form = $(this).closest('form').serializeArray();
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_integrate_recaptcha_function',
                    nonce: object_kcgform.nonce,
                    'data' : form,
                }
            }).done(function(response) {
                if(response['status'] == true) {
                    window.location.replace(response['redirect']);
                } else {
                    alert(response['message']);
                }
                $('.kcgform-captcha-integration').attr('disabled', false);
            }).fail(function(response) {
                console.log(response);
                $('.kcgform-captcha-integration').attr('disabled', false);
            });
        });

        // FEATURES INTEGRATION
        $(document).on('click', '.kcgform-features-integration', function(){
            $(this).attr('disabled', true);
            let form = $(this).closest('form').serializeArray();
            $(this).closest('form').find('input[type="checkbox"]').each(function() {
                form.push({'name' : $(this).attr('name'), 'value' : $(this).val()});
            });
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_integrate_features_function',
                    nonce: object_kcgform.nonce,
                    'data' : form,
                }
            }).done(function(response) {
                if(response['status'] == true) {
                    window.location.replace(response['redirect']);
                } else {
                    alert(response['message']);
                }
                $('.kcgform-features-integration').attr('disabled', false);
            }).fail(function(response) {
                console.log(response);
                $('.kcgform-features-integration').attr('disabled', false);
            });
        });

        // ENABLE MAILCHIMP SETTINGS
        $(document).on('click', '.kcgform-switch-checkbox', function(){
			if($(this).find('input[type="checkbox"]').prop('checked') == true){
				$(this).closest('.kcgform-mailchimp-field-wrapper').find('.kcgform-mailchimp-settings-wrapper').addClass('active');
			} else {
				$(this).closest('.kcgform-mailchimp-field-wrapper').find('.kcgform-mailchimp-settings-wrapper').removeClass('active');
			}
        });

        if($('.kcgform-switch-field-wrapper').length > 0) {
            $(document).on('click', '.kcgform-switch-checkbox', function(){
                if($(this).find('input[type="checkbox"]').prop('checked') == true) {
                    $(this).closest('.kcgform-switch-field-slider-wrapper').addClass('active');
                    $(this).find('input[type="checkbox"]').val('yes');
                } 
                if($(this).find('input[type="checkbox"]').prop('checked') == false) {
                    $(this).closest('.kcgform-switch-field-slider-wrapper').removeClass('active');
                    $(this).find('input[type="checkbox"]').val('no');
                }
            });
        }

        // MAILCHIMP INTEGRATION
        $(document).on('click', '.kcgform-mailchimp-integration', function(){
            $(this).attr('disabled', true);
            let form = $(this).closest('form').serializeArray();
            $(this).closest('form').find('input[type="checkbox"]').each(function() {
                form.push({'name' : $(this).attr('name'), 'value' : $(this).val()});
            });
            
            $.ajax({
                type: 'POST',
                url: object_kcgform.siteurl,
                data: {
                    action: 'kcgform_integrate_mailchimp_function',
                    nonce: object_kcgform.nonce,
                    'data' : form,
                }
            }).done(function(response) {
                console.log(response);
                if(response['status'] == true) {
                    window.location.replace(response['redirect']);
                } else {
                    alert(response['message']);
                }
                $('.kcgform-mailchimp-integration').attr('disabled', false);
            }).fail(function(response) {
                console.log(response);
                $('.kcgform-mailchimp-integration').attr('disabled', false);
            });
        });


        // SEND TO EMAIL TYPE
        $(document).on('click change', '.kcgform-sendto-type', function(){
            $(this).closest('.kcgform-notification-setitngs-contents-wrapper').find('.kcgfom-send-to-type').removeClass('active');
            $(this).closest('.kcgform-notification-setitngs-contents-wrapper').find('.kcgfom-send-to-type[data-to-type="'+$(this).val()+'"]').addClass('active');
        });

        // FORM SETTINGS TAB
        $(document).on('click', '.kcgform-settings-sidebar ul li a', function(e) {
            e.preventDefault();
            $('.kcgform-settings-sidebar ul li a').removeClass('active');
            $('.kcgform-settings-content-panel').hide();
            var tabID = $(this).attr('href');
            $(this).addClass('active');
            if(tabID.startsWith('#')){
                $(tabID).show();
            }
        });

        // DROPDOWN OPTIONS SETUP
        $(document).on('click', '.kcgform-another-dropdown-option button', function() {
            $('.kcgform-fields-popup').fadeOut();
            var fieldID = $(this).closest('.kcgform-field-wrapper').attr('id');
            var inputType = $(this).closest('.kcgform-field-wrapper').data('type');
            var placeholder = $(this).closest('.kcgform-field-wrapper').find('input[name="kcgform-field-placeholder"]').val();
            var dropdown = [];
            $('.kcgform-fields-popup .kcgform-btn').removeClass('kcgform-add-bulk-checkbox-radio').addClass('kcgform-add-bulk-dropdown');
            $('.kcgform-fields-popup .kcgform-field').show();
            $('input[name="kcgform-dropdown-null"]').val(placeholder);
            $(this).closest('.kcgform-field-wrapper').find('select option').each(function() {
                if($(this).val() != '') {
                    dropdown.push($(this).val());
                }
            });
            $('.kcgform-fields-popup').find('.kcgform-field-popup-bulk-content').html('<textarea class="kcgfrom-bulk-values" data-field="'+fieldID+'">'+dropdown.join(', ')+'</textarea>');
            $('.kcgform-fields-popup').fadeIn();
        });

        // INPUT LABEL ADD
        $(document).on('blur', 'input[name="kcgform-field-label"]', function(e){
            e.preventDefault();
            var inputType = $(this).closest('.kcgform-field-wrapper').data('type');
            var label = $(this).val();
            if(label) {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-label-area label').text(label);
            } else {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-label-area label').text(inputType);
            }
        });

        // INPUT NAME FIELD LABEL ADD
        $(document).on('blur', '.kcgform-name-label', function(e){
            e.preventDefault();
            var label = $(this).val();
            var labName = $(this).attr('name');
            if( (labName == 'kcgform-fname-label') && label) {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-fname-label label').text(label);
            }
            if( (labName == 'kcgform-lname-label') && label) {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-lname-label label').text(label);
            }
            if( (labName == 'kcgform-full-name-label') && label) {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-full-name-label label').text(label);
            }
        });

        // INPUT PLACEHOLDER ADD
        $(document).on('blur', 'input[name="kcgform-field-placeholder"]', function(e){
            e.preventDefault();
            var inputType = $(this).closest('.kcgform-field-wrapper').data('type');
            var placeholder = $(this).val();
            if(placeholder) {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-input').attr('placeholder', placeholder);
            } else if(placeholder == '') {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-input').attr('placeholder', '');
            }
        });

        // SET REQUIRED FIELD
        $(document).on('click', '.kcgform-required-set', function(){
            if($(this).prop("checked") == true){
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-label-area label').append(' <span class="kcgform-required">*</span>');
            } else if($(this).prop("checked") == false){
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-required').remove();
            }
        });

        // CLOSE BULK POPUP
        $(document).on('click', '.kcgform-close-bulkpopup', function(e){
            e.preventDefault();
            $('.kcgform-fields-popup').fadeOut();
        });

        // ADD BULD DROPDOWN LIST 
        $(document).on('click', '.kcgform-add-bulk-dropdown', function(e){
            e.preventDefault();
            $(this).attr('disabled', true);
            var dropdownList = $('.kcgfrom-bulk-values').val();
            var fieldID = $('.kcgfrom-bulk-values').data('field');
            var nullOption = $('input[name="kcgform-dropdown-null"]').val();
            if(dropdownList) {
                $.ajax({
                    type: 'POST',
                    url: object_kcgform.siteurl,
                    data: {
                        action: 'kcgform_add_bulk_dropdown_lists',
                        nonce: object_kcgform.nonce,
                        'bulk-lists' : dropdownList,
                        'black-options': nullOption,
                    }
                }).done(function(response) {
                    $('#'+fieldID).find('select').html(response['html']);
                    $('#'+fieldID).find('input[name="kcgform-field-placeholder"]').val(response['placeholder']);
                    $('.kcgform-fields-popup').fadeOut();
                    $('.kcgfrom-bulk-values').attr('data-field', '').val('');
                    $('.kcgform-add-bulk-dropdown').attr('disabled', false);
                }).fail(function(response) {
                    $('.kcgform-add-bulk-dropdown').attr('disabled', false);
                    console.log(response); 
                });
            } else {
                alert('Please add dropdown options.');
                $('.kcgform-add-bulk-dropdown').attr('disabled', false);
            }
        });

        // DELETE FIELD
        $(document).on('click', '.kcgform-create-wrapper .kcgform-delete-field', function(e){
            e.preventDefault();
            if (confirm('Are you sute to delete this field?')) {
                $(this).closest('.kcgform-field-wrapper').remove();
            }
            return false;
        });

        // FIELDS SETTINGS TOGGLER
        $(document).on('click', '.kcgform-field-tabs', function(e){
            e.preventDefault();
            if($(this).closest('.kcgform-field-wrapper').hasClass('active')) {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-inner-wrapper').slideUp();
                $(this).closest('.kcgform-field-wrapper').removeClass('active');
            } else {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-inner-wrapper').slideDown();
                $(this).closest('.kcgform-field-wrapper').addClass('active');
            }
        });

        // CHECKBOX CHOOSE SETUP
        $(document).on('click', '.kcgform-another-checkbox-options button', function(){
            $('.kcgform-fields-popup .kcgform-field').hide();
            $('.kcgform-fields-popup .kcgform-btn').removeClass('kcgform-add-bulk-dropdown').addClass('kcgform-add-bulk-checkbox-radio');
            var fieldID = $(this).closest('.kcgform-field-wrapper').attr('id');
            var inputType = $(this).closest('.kcgform-field-wrapper').data('type');
            var checkboxs = [];
            if(inputType == 'checkbox') {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-area .kcgform-checkbox-wrapper').each(function() {
                    checkboxs.push($(this).find('label').text());
                });
                $('.kcgform-fields-popup').find('.kcgform-field-popup-bulk-content').html('<textarea class="kcgfrom-bulk-values" data-field="'+fieldID+'">'+checkboxs.join(', ')+'</textarea>');
                $('.kcgform-fields-popup').fadeIn();
            } 
        });

        // RADIOBUTTONS CHOOSE SETUP
        $(document).on('click', '.kcgform-another-options button', function(){
            $('.kcgform-fields-popup .kcgform-field').hide();
            $('.kcgform-fields-popup .kcgform-btn').removeClass('kcgform-add-bulk-dropdown').addClass('kcgform-add-bulk-checkbox-radio');
            var fieldID = $(this).closest('.kcgform-field-wrapper').attr('id');
            var inputType = $(this).closest('.kcgform-field-wrapper').data('type');
            var radioButtons = [];
            if(inputType == 'radiobuttons') {
                $(this).closest('.kcgform-field-wrapper').find('.kcgform-field-area .kcgform-radio-wrapper').each(function() {
                    radioButtons.push($(this).find('label').text());
                });
                $('.kcgform-fields-popup').find('.kcgform-field-popup-bulk-content').html('<textarea class="kcgfrom-bulk-values" data-field="'+fieldID+'">'+radioButtons.join(', ')+'</textarea>');
                $('.kcgform-fields-popup').fadeIn();
            }
        });

        // ADD BULD CHECKBOX OR RADIO BUTTON LIST 
        $(document).on('click', '.kcgform-add-bulk-checkbox-radio', function(e){
            e.preventDefault();
            $(this).attr('disabled', true);
            var bulkLists = $(this).closest('.kcgform-fields-popup').find('.kcgfrom-bulk-values').val();
            var fieldID = $(this).closest('.kcgform-fields-popup').find('.kcgfrom-bulk-values').data('field');
            var inputType = $('#'+fieldID).data('type');
            if(bulkLists) {
                $.ajax({
                    type: 'POST',
                    url: object_kcgform.siteurl,
                    data: {
                        action: 'kcgform_add_bulk_lists',
                        nonce: object_kcgform.nonce,
                        'bulk-lists' : bulkLists,
                        'input-type': inputType,
                        'field-id': fieldID,
                    }
                }).done(function(response) {
                    $('#'+fieldID).find('.kcgform-field-area').html(response['html']);
                    $('.kcgfrom-bulk-values').remove();
                    $('.kcgform-fields-popup').fadeOut();
                    $('.kcgform-add-bulk-checkbox-radio').attr('disabled', false);
                }).fail(function(response) {
                    $('.kcgform-add-bulk-checkbox-radio').attr('disabled', false);
                    console.log(response); 
                });
            } else {
                alert('Please add bulk lists.');
                $('.kcgform-add-bulk-checkbox-radio').attr('disabled', false);
            }
        });

        $(document).on('change', 'select[name="kcgform-confirmation-type"]', function(){
            var conType = $(this).val();
            $('.kcgform-confirmation-types').removeClass('active');
            // console.log(conType);
            if(conType) {
                $('.kcgform-confirmation-types[data-type="'+conType+'"]').addClass('active');
            }
        });

        // EXPORT FORM ENTRIES
        $(document).on('click', '.kcgform-entries-list .kcgform-export-entries-button', function(e){
			e.preventDefault();
            $(this).attr('disabled', true);
            var formID = $(this).data('form');
            var fileName = $(this).data('name');
			if(formID != '') {
				$.ajax({
					type: 'POST',
					url: object_kcgform.siteurl,
					data: {
						action: 'kcgform_export_form_entries',
						nonce: object_kcgform.nonce,
						'form-id' : formID,
					}
				}).done(function(data) {
					var blob=new Blob([data]);
					var link=document.createElement('a');
					link.href=window.URL.createObjectURL(blob);
					link.download= fileName;
					link.click();
					$('.kcgform-entries-list .kcgform-export-entries-button').attr('disabled', false);
				}).fail(function(response) {
					console.log(response);
					$('.kcgform-entries-list .kcgform-export-entries-button').attr('disabled', false);
				});
			}
        });

        // GET FIELD ID FUNCTION
        function kcgform_get_field_id(selector){
            var maximum = 0;
            $(selector).each(function() {
              var value = parseFloat($(this).data('id'));
              maximum = (value > maximum) ? value : maximum;
            });
            return maximum;
        }
		
        
    });

}(jQuery));