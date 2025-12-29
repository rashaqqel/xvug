var SendProcessGsuite = function() {
    var initPage = function() {
        $('#accounts').val(null).change();
        $('#available-users').html('').val(null).change();
        $('#selected-users').html('').val(null).change();

        $('#affiliate-networks').val(null);
        $('#affiliate-networks').selectpicker('refresh');
        $('#affiliate-networks').change();

        $('#offers').html('').val(null);
        $('#offers').selectpicker('refresh');
        $('#offers').change();

        $('#filter-select-type').val('users-by-email');
        $('#filter-select-type').selectpicker('refresh');
        $('#filter-select-type').change();

        $('select#data-providers-ids option').each(function() {
            if ($(this).attr('value') != '') {
                $(this).prop('selected', true);
                return false;
            }
        });
        $('#data-providers-ids').selectpicker('refresh');

        $('select#isps option').each(function() {
            if ($(this).attr('value') != '') {
                $(this).prop('selected', true);
                return false;
            }
        });
        $('#isps').selectpicker('refresh');

        /*window.onbeforeunload = function(e) {
            e = e || window.event;

            if (e) {
                e.returnValue = 'Are you sure ?';
            }

            return 'Are you sure ?';
        };*/
    };

    var handleTinyMCE = function() {
        tinymce.init({
            selector: ".tnymce",
            plugins: 'print preview searchreplace autolink directionality visualblocks visualchars fullscreen image link media code table charmap hr pagebreak nonbreaking anchor lists wordcount imagetools textpattern help charmap quickbars emoticons',
            mobile: {
              plugins: 'print preview searchreplace autolink directionality visualblocks visualchars fullscreen image link media code table charmap hr pagebreak nonbreaking anchor lists wordcount textpattern help charmap quickbars emoticons'
            },
            menubar: 'file edit view insert format tools table tc help',
            toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect code | alignleft aligncenter alignright alignjustify | outdent indent | numlist bullist | forecolor backcolor removeformat | pagebreak | charmap emoticons | fullscreen code preview print | insertfile image media link anchor | a11ycheck ltr rtl | showcomments addcomment',
            template_cdate_format: '[Date Created (CDATE): %m/%d/%Y : %H:%M:%S]',
            template_mdate_format: '[Date Modified (MDATE): %m/%d/%Y : %H:%M:%S]',
            quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote quickimage quicktable',
            noneditable_noneditable_class: "mceNonEditable",
            toolbar_mode: 'sliding',
            contextmenu: "link image imagetools table configurepermanentpen"
        });
    }

    var handleSelects = function() {
        $('.select-all-options').unbind("click").on('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            var parent = $(this).closest('div.form-group');
            var target = $(this).attr('data-target');
            var select = parent.find('select' + target).first();

            $(select).find('option').each(function() {
                $(this).prop('selected', true);
            });

            select.change();
        });

        $('.deselect-all-options').unbind("click").on('click', function(e) {
            e.stopPropagation();
            e.preventDefault();

            var parent = $(this).closest('div.form-group');
            var target = $(this).attr('data-target');
            var select = parent.find('select' + target).first();

            $(select).find('option').each(function() {
                $(this).prop('selected', false);
            });

            select.change();
        });

        $('select.select-actions').on('change', function(e) {
            e.stopPropagation();
            var count = $('option:selected', this).length;
            var parent = $(this).closest('div.form-group');
            var sibling = parent.find('span.options-sum').first();
            sibling.html('( ' + count + ' Selected )');
        });

        $('.move-selected-emails').unbind("click").on('click', function(e) {
            e.stopPropagation();
            e.preventDefault();

            var from = $(this).attr('data-from');
            var to = $(this).attr('data-to');

            $('#' + from + ' option:selected').each(function() {
                $(this).remove().appendTo('#' + to);
            });
            
            $('#' + from).change();
            $('#' + to).change();
        });
    };

    var handleCopyingElements = function() {
        new Clipboard('.copy-selected-accounts', {
            text: function() {
                var text = "";
                var index = 0;

                $('#accounts option:selected').each(function() {
                    text += $(this).html().trim() + "\n";
                    index++;
                });

                return text.slice(0, -1);
            }
        });
        
        new Clipboard('.copy-selected-emails', 
        {
            text: function(trigger) 
            {
                var target = trigger.getAttribute('data-target');
                var text = "";
                var index = 0;

                $('#' + target + ' option:selected').each(function() {
                    text += $(this).attr('data-email').trim() + "\n";
                    index++;
                });

                return text.slice(0, -1);
            }
        });

        new Clipboard('.copy-selected-from-name', {
            text: function() {
                var selectedOption = $('#from-names').find('option:selected').first();
                var text = "";
                var fromEncoding = $("#from-names-encoding").val();

                if (selectedOption != undefined) {
                    text = selectedOption.html();

                    if (fromEncoding == 'b64') {
                        text = "=?UTF-8?B?" + btoa(text) + "?=";
                    } else if (fromEncoding == 'uni') {
                        text = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(text).replaceAll(" ", '=') + "?=";
                    }
                }

                return text;
            }
        });

        new Clipboard('.copy-all-from-names', {
            text: function() {
                var text = "";
                var index = 0;
                var fromEncoding = $("#from-names-encoding").val();

                $('#from-names').find("option").each(function() {
                    if (index > 0) {
                        var value = $(this).html();

                        if (fromEncoding == 'b64') {
                            value = "=?UTF-8?B?" + btoa(value) + "?=";
                        } else if (fromEncoding == 'uni') {
                            value = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(value).replaceAll(" ", '=') + "?=";
                        }

                        text += value + "\n";
                    }

                    index++;
                });

                return text;
            }
        });

        new Clipboard('.copy-selected-subject', {
            text: function() {
                var selectedOption = $('#subjects').find('option:selected').first();
                var subjectEncoding = $("#subjects-encoding").val();
                var text = "";

                if (selectedOption != undefined) {
                    text = selectedOption.html();

                    if (subjectEncoding == 'b64') {
                        text = "=?UTF-8?B?" + btoa(text) + "?=";
                    } else if (subjectEncoding == 'uni') {
                        text = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(text).replaceAll(" ", '=') + "?=";
                    }
                }

                return text;
            }
        });

        new Clipboard('.copy-all-subjects', {
            text: function() {
                var text = "";
                var index = 0;
                var subjectEncoding = $("#subjects-encoding").val();

                $('#subjects').find("option").each(function() {
                    if (index > 0) {
                        var value = $(this).html();

                        if (subjectEncoding == 'b64') {
                            value = "=?UTF-8?B?" + btoa(value) + "?=";
                        } else if (subjectEncoding == 'uni') {
                            value = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(value).replaceAll(" ", '=') + "?=";
                        }

                        text += value + "\n";
                    }

                    index++;
                });

                return text;
            }
        });
    };

    var handleFilterSelection = function() {
        $('.filter-selection').on('click', function() {
            var type = $('#filter-select-type').val();
            var values = $('#filter-select-text').val();
            values = values.split("\n");

            if (values != null && values != '' && values.length > 0) {
                if (type == 'accounts-by-name') {
                    $('#accounts').val(null).change();

                    $('#accounts option').each(function() {
                        var selected = false;

                        for (var i in values) {
                            if ($(this).html().trim().toLowerCase() == values[i].trim().toLowerCase()) {
                                selected = true;
                                break;
                            }
                        }

                        $(this).prop('selected', selected);
                    });

                    $('#accounts').change();
                } else if (type == 'accounts-by-name-cont') {
                    $('#accounts').val(null).change();

                    $('#accounts option').each(function() {
                        var selected = false;

                        for (var i in values) {
                            if ($(this).html().trim().toLowerCase().indexOf(values[i].trim().toLowerCase()) > -1) {
                                selected = true;
                                break;
                            }
                        }

                        $(this).prop('selected', selected);
                    });

                    $('#accounts').change();
                } else if (type == 'accounts-by-name-rev') {
                    $('#accounts').val(null).change();

                    $('#accounts option').each(function() {
                        var found = false;

                        for (var i in values) {
                            if ($(this).html().trim().toLowerCase() == values[i].trim().toLowerCase()) {
                                found = true;
                                break;
                            }
                        }

                        if(found == false) $(this).prop('selected',true);
                    });

                    $('#accounts').change();
                } else {
                    var data = {
                        'controller': 'GsuiteApi',
                        'action': 'accountsFilterSearch',
                        'parameters': {
                            'type': type,
                            'accounts-ids': $('#accounts').val(),
                            'values': values
                        }
                    };

                    $.ajax({
                        type: 'POST',
                        url: iResponse.getBaseURL() + '/api.json',
                        data: data,
                        dataType: 'JSON',
                        async: SendProcessGsuite.async,
                        success: function(result) {
                            if (result != false) {
                                var status = result['status'];

                                if (status == 200) {
                                    SendProcessGsuite.async = false;

                                    $('#accounts').val(result['data']['accounts']);
                                    $('#accounts').change();

                                    $('.move-selected-emails[data-from=selected-users]').click();

                                    $('#available-users option').each(function() {
                                        $(this).prop('selected', false);
                                    });

                                    $('#available-users').change();
                                    $('#selected-users').change();

                                    switch (type) {
                                        case 'users-by-email':
                                        {
                                            $('#available-users option').each(function()
                                            {
                                                var selected = false;

                                                for (var i in values)
                                                {
                                                    if($(this).attr('data-email').trim().toLowerCase() == values[i].trim().toLowerCase())
                                                    {
                                                        selected = true;
                                                        break;
                                                    }
                                                }

                                                $(this).prop('selected',selected);
                                            });

                                            break; 
                                        }
                                        case 'users-by-email-rev':
                                        {
                                            $('#available-users option').each(function()
                                            {
                                                var found = false;

                                                for (var i in values)
                                                {
                                                    if($(this).attr('data-email').trim().toLowerCase() == values[i].trim().toLowerCase())
                                                    {
                                                        found = true;
                                                        break;
                                                    }
                                                }

                                                if(found == false) $(this).prop('selected',true);
                                            });

                                            break; 
                                        }
                                    }
                                    
                                    $('#available-users').change();
                                    $('#selected-users').change();
                                    $('.move-selected-emails[data-from=available-users]').click();
                                    
                                    SendProcessGsuite.async = true;
                                }
                                else
                                {
                                    iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                                }
                            }

                            iResponse.unblockUI();
                        },
                        error: function (jqXHR, textStatus, errorThrown) 
                        {
                            iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                            iResponse.unblockUI();
                        }
                    });
                }
            }
        });
        
        $('.data-filter-selection').on('click',function()
        {
            var values = $('#data-filter-select-text').val().split("\n");
            
            if(values != null && values != '' && values.length > 0)
            {
                if($('.data-lists-row').size() != 0)
                {
                    // hide all lists
                    $('.data-lists-row');
                    
                    // deselect all 
                    $('.data-list-switch').each(function()
                    {
                        // get container
                        var container = $(this).closest('.data-lists-row');
                        
                        // hide container
                        container.hide();
                    });

                    // enable filtered
                    for (var i in values)
                    {
                        $('.data-list-switch').each(function()
                        {
                            // get container
                            var container = $(this).closest('.data-lists-row');
                            var label = container.find('label').first().text();
                            
                            if(label.toLowerCase().includes(values[i].toLowerCase()))
                            {
                                // show container
                                container.show();
                            }
                        });
                    }
                }
            }
            else
            {
                $('.data-lists-row').show();
            }
        });
    };
    
    var handleRandomizeLines = function()
    {
        $('.randomize-lines').click(function(e)
        {
            e.preventDefault();
            
            var target = $(this).attr('data-randomize-target');
            var values = $('#' + target).val().replace(/^\s*[\r\n]/gm,"").split("\n");
            
            if(values.length > 0)
            {
                var currentIndex = values.length, temporaryValue, randomIndex;

                while (0 !== currentIndex) 
                {
                  randomIndex = Math.floor(Math.random() * currentIndex);
                  currentIndex -= 1;

                  temporaryValue = values[currentIndex];
                  values[currentIndex] = values[randomIndex];
                  values[randomIndex] = temporaryValue;
                }
            }
            
            $('#' + target).val(values.join("\n"));
        });
        
        $('.randomize-headers-lines').click(function(e)
        {
            e.preventDefault();

            var values = $('#headers-tabs .tab-pane.active textarea').val().replace(/^\s*[\r\n]/gm,"").split("\n");
            
            if(values.length > 0)
            {
                var currentIndex = values.length, temporaryValue, randomIndex;

                while (0 !== currentIndex) 
                {
                  randomIndex = Math.floor(Math.random() * currentIndex);
                  currentIndex -= 1;

                  temporaryValue = values[currentIndex];
                  values[currentIndex] = values[randomIndex];
                  values[randomIndex] = temporaryValue;
                }
            }
            
            $('#headers-tabs .tab-pane.active textarea').val(values.join("\n"));
        });
        
        $('.randomize-placeholders-lines').click(function(e)
        {
            e.preventDefault();

            var values = $('#placeholders-tabs .tab-pane.active textarea').val().replace(/^\s*[\r\n]/gm,"").split("\n");
            
            if(values.length > 0)
            {
                var currentIndex = values.length, temporaryValue, randomIndex;

                while (0 !== currentIndex) 
                {
                  randomIndex = Math.floor(Math.random() * currentIndex);
                  currentIndex -= 1;

                  temporaryValue = values[currentIndex];
                  values[currentIndex] = values[randomIndex];
                  values[randomIndex] = temporaryValue;
                }
            }
            
            $('#placeholders-tabs .tab-pane.active textarea').val(values.join("\n"));
        });
        
        $('.calculate-lines').bind('input propertychange', function()
        {
            var values = $(this).val().replace(/^\s*[\r\n]/gm,"").split("\n");
            $(this).closest('.form-group').find('.lines-sum').first().html('( ' + values.length + ' Lines )');
        });
    };
	
	var handlePopupMenu = function()
    {
        $('#accounts option').contextmenu({
            target: '#pmta-contextual-menu',
            before: function (e, element, target) 
            {
                e.preventDefault();
                $('#pmta-contextual-menu').attr('data-element-clicked',e.target.getAttribute('data-main-ip'));
                return true;
            }
        });
        
        $('#send-process-form').contextmenu({target: '#send-process-contextual-menu'});
    };
    
    var handleMenuitemsEvent = function()
    {        
        $('.send-drop-trigger').click(function(e)
        {
            e.preventDefault();
            submitForm('Drop',null);
        });
		
		$('.send-test-all-trigger').click(function(e)
        {
            e.preventDefault();
            submitForm('Test All',null);
        });
        
        $('.send-test-emails-trigger',null).click(function(e)
        {
            e.preventDefault();
            submitForm('Test Emails',null);
        });
        
        $('.send-test-placeholders-trigger').click(function(e)
        {
            e.preventDefault();
            submitForm('Test Placeholders',null);
        });
        
        $('.send-help').click(function(e)
        {
            e.preventDefault();
            $('#gsuite-drops-helper').modal('toggle');
        });
    };
        
    var handlePlaceholders = function()
    {
        $('.add-placeholders').on('click',function(e) 
        { 
            e.preventDefault();
            var index = $('#placeholders-tabs').find('.nav-tabs').find('li.tab').size() + 1;
            $('#placeholders-tabs').find('.nav-tabs').first().append('<li class="tab" data-index="' + index + '"><a id="placeholders-tab-click-' + index + '" href="#placeholders-tab' + index + '" data-toggle="tab">Placeholder ' + index + ' &nbsp;&nbsp;&nbsp;<i class="fa fa-close delete-placeholder-tab pull-right" style="cursor: pointer" data-tab-index="' + index + '"></i></a></li>');
            $('#placeholders-tabs').find('.tab-content').first().append('<div class="tab-pane" id="placeholders-tab' + index + '" data-index="' + index + '"> <div class="row"> <div class="col-md-6"> <div class="form-group"> <label class="control-label full-width">Placeholder Rotation</label> <input id="placeholder-rotation' + index + '" type="text" class="form-control input-number placeholders-rotation" value="1"> </div> </div> <div class="col-md-6"> <div class="form-group"> <label class="control-label">Combination</label> <br/> <input id="placeholder-combination' + index + '" type="checkbox" class="make-switch placeholders-combination" data-on-text="ON" data-off-text="OFF" data-size="normal" style="width: 100%"> </div> </div> </div> <div class="row"> <div class="col-md-12"> <div class="form-group"> <label class="control-label full-width"> Placeholders ( Separated By Line ) <span class="lines-sum" style="margin-left: 5px;">( 0 Lines )</span> </label> <textarea id="placeholder' + index + '" type="text" name="placeholders[]" class="form-control calculate-lines" style="height: 223px" spellcheck="off" wrap="off"></textarea></div></div></div></div>');
            $('#placeholders-count').html('( ' + index + ' placeholder(s) found )');
   
            if ($().tabdrop)
            {
                $('.tabbable-tabdrop .nav-pills, .tabbable-tabdrop .nav-tabs').tabdrop({
                    text: '<i class="fa fa-ellipsis-v"></i>&nbsp;<i class="fa fa-angle-down"></i>'
                });
            }
            
            handleRandomizeLines();
            $(".make-switch").bootstrapSwitch();    
                
            $('.placeholders-combination').on('switchChange.bootstrapSwitch', function(event, state) 
            { 
                event.preventDefault();
                var target = $(this).closest('.tab-pane').find('.placeholders-rotation').first();

                if(state == true)
                {
                    target.val('1');
                    target.prop('disabled',true);
                    return false;
                }
                else
                {
                    target.val('1');
                    target.prop('disabled',false);
                    return false;
                }
            });
            window.dispatchEvent(new Event('resize'));
            handlePlaceholderRemoveEvent();
        });
        
        $('.reset-placeholders').on('click',function(e)
        {
            e.preventDefault();
            
            swal({
                title: "Are you sure ?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function()
            {
                var tabsHeaders = '<ul class="nav nav-tabs"><li class="tab active" data-index="1"><a id="placeholders-tab-click-1" href="#placeholders-tab1" data-toggle="tab">Placeholder 1 </a></li></ul>';
                var tabs = '<div class="tab-content"><div class="tab-pane active" id="placeholders-tab1" data-index="1"> <div class="row"> <div class="col-md-6"> <div class="form-group"> <label class="control-label full-width">Placeholder Rotation</label> <input id="placeholder-rotation1" type="text" class="form-control input-number placeholders-rotation" value="1"> </div> </div> <div class="col-md-6"> <div class="form-group"> <label class="control-label">Combination</label> <br/> <input id="placeholder-combionation1" type="checkbox" class="make-switch placeholders-combination" data-on-text="ON" data-off-text="OFF" data-size="normal" style="width: 100%"> </div> </div> </div> <div class="row"> <div class="col-md-12"> <div class="form-group"> <label class="control-label full-width"> Placeholders ( Separated By Line ) <span class="lines-sum" style="margin-left: 5px;">( 0 Lines )</span> </label> <textarea id="placeholder1" type="text" name="placeholders[]" class="form-control calculate-lines" style="height: 223px" spellcheck="off" wrap="off"></textarea></div></div></div></div></div>';
                
                // delete all previous placeholders
                $('#placeholders-tabs').html('');
                $('#placeholders-tabs').html(tabsHeaders + tabs);
                $('#placeholders-count').html('( 1 placeholder found )');
                
                if ($().tabdrop)
                {
                    $('.tabbable-tabdrop .nav-pills, .tabbable-tabdrop .nav-tabs').tabdrop({
                        text: '<i class="fa fa-ellipsis-v"></i>&nbsp;<i class="fa fa-angle-down"></i>'
                    });
                }
                
                handleRandomizeLines();
                $(".make-switch").bootstrapSwitch();
                
                $('.placeholders-combination').on('switchChange.bootstrapSwitch', function(event, state) 
                { 
                    event.preventDefault();
                    var target = $(this).closest('.tab-pane').find('.placeholders-rotation').first();

                    if(state == true)
                    {
                        target.val('1');
                        target.prop('disabled',true);
                        return false;
                    }
                    else
                    {
                        target.val('1');
                        target.prop('disabled',false);
                        return false;
                    }
                });
        
                window.dispatchEvent(new Event('resize'));
            });
        });
    }
    
    var handleHeaders = function()
    {
        $('.add-headers').on('click',function(e) 
        { 
            e.preventDefault();
            //var type = $('#smtp-mta-switcher').bootstrapSwitch('state') == true ? 'mta' : 'smtp';
            var index = $('#headers-tabs').find('.nav-tabs').find('li.tab').size() + 1;
            $('#headers-tabs').find('.nav-tabs').first().append('<li class="tab" data-index="' + index + '"><a id="tab-click-' + index + '" href="#tab' + index + '" data-toggle="tab">Header ' + index + ' &nbsp;&nbsp;&nbsp;<i class="fa fa-close delete-tab pull-right" style="cursor: pointer" data-tab-index="' + index + '"></i></a></li>');
            $('#headers-tabs').find('.tab-content').first().append('<div class="tab-pane" id="tab' + index + '"><textarea id="header' + index + '" data-widearea="enable" class="form-control" style="height: 300px;" name="headers[]" spellcheck="false" wrap="on">' + atob($('.reset-headers').first().attr('data-original-gsuite-header')) + '</textarea></div>');
            $('#headers-count').html('( ' + index + ' header(s) found )');
   
            if ($().tabdrop)
            {
                $('.tabbable-tabdrop .nav-pills, .tabbable-tabdrop .nav-tabs').tabdrop({
                    text: '<i class="fa fa-ellipsis-v"></i>&nbsp;<i class="fa fa-angle-down"></i>'
                });
            }
            
            // initial wideArea
            wideArea();
                
            window.dispatchEvent(new Event('resize'));
            handleHeaderRemoveEvent();
        });
        
        $('.upload-headers').on('click',function(e) { e.preventDefault(); $('#headers-file').click(); }); 
        
        $('#headers-file').on('change',function()
        {
            var files = document.getElementById('headers-file').files;

            if(files != null && files != undefined && files.length > 0)
            {
                var index = 1;

                // delete all previous headers
                $('#headers-tabs .nav-tabs').html('');
                $('#headers-tabs .tab-content').html('');
                
                for (var i = 0; i < files.length; i++) 
                {
                    var reader = new FileReader();
                    reader.readAsText(files[i],'UTF-8');

                    reader.onload = function(e) 
                    {
                        var content = e.target.result;
                        
                        if(content != null && content != undefined && content != '')
                        {
                            var active = index == 1 ? 'active' : '';
                            var closeButton = index != 1 ? '&nbsp;&nbsp;&nbsp;<i class="fa fa-close delete-tab pull-right" style="cursor: pointer" data-tab-index="' + index + '"></i>' : '';
                            $('#headers-tabs .nav-tabs').append('<li class="tab" data-index="' + index + '"><a id="tab-click-' + index + '" href="#tab' + index + '" data-toggle="tab">Header ' + index + ' ' + closeButton + '</a></li>');
                            $('#headers-tabs .tab-content').append('<div class="tab-pane ' + active + '" id="tab' + index + '"><textarea id="header' + index + '" data-widearea="enable" class="form-control" style="height: 300px;" name="headers[]" spellcheck="false" wrap="on">' + content + '</textarea></div>');
                            $('#headers-count').html('( ' + index + ' header(s) found )');
                            index++;
                            
                            if ($().tabdrop)
                            {
                                $('.tabbable-tabdrop .nav-pills, .tabbable-tabdrop .nav-tabs').tabdrop({
                                    text: '<i class="fa fa-ellipsis-v"></i>&nbsp;<i class="fa fa-angle-down"></i>'
                                });
                            }
                            
                            // initial wideArea
                            wideArea();
                            
                            window.dispatchEvent(new Event('resize'));
                            handleHeaderRemoveEvent();
                        }
                    };
                }
            }
        });
        
        $('.reset-headers').on('click',function(e)
        {
            e.preventDefault();
            
            swal({
                title: "Are you sure ?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function()
            {
                //var type = $('#smtp-mta-switcher').bootstrapSwitch('state') == true ? 'mta' : 'smtp';
                var headers = [atob($('.reset-headers').first().attr('data-original-gsuite-header'))];
                var tabsHeaders = '<ul class="nav nav-tabs">';
                var tabs = '<div class="tab-content">';
                var index = 1;

                // delete all previous headers
                $('#headers-tabs').html('');

                for (var i in headers) 
                {
                    var active = index == 1 ? 'active' : '';
                    tabsHeaders += '<li class="tab ' + active + '"><a id="tab-click-' + index + '" href="#tab' + index + '" data-toggle="tab">Header ' + index + '</a></li>';
                    tabs += '<div class="tab-pane ' + active + '" id="tab' + index + '"><textarea id="header' + index + '" data-widearea="enable" class="form-control" style="height: 300px;" name="headers[]" spellcheck="false" wrap="on">' + headers[i] + '</textarea></div>';
                    index++;
                }

                tabsHeaders += '</ul>';
                tabs += '</div>';

                $('#headers-tabs').html(tabsHeaders + tabs);
                $('#headers-count').html('( 1 header found )');
                
                if ($().tabdrop)
                {
                    $('.tabbable-tabdrop .nav-pills, .tabbable-tabdrop .nav-tabs').tabdrop({
                        text: '<i class="fa fa-ellipsis-v"></i>&nbsp;<i class="fa fa-angle-down"></i>'
                    });
                }
                
                // initial wideArea
                wideArea();
                
                window.dispatchEvent(new Event('resize'));
            });
        });
        
        $('.select-predefined-headers').on('click',function(e)
        {
            e.preventDefault();
            $('#headers-display').modal('toggle');
        });
        
        $('#apply-headers').on('click',function(e)
        {
            e.preventDefault();
            
            $('#predefined-headers option:selected').each(function()
            {
                var index = $('#headers-tabs').find('.nav-tabs').find('li.tab').size() + 1;
                $('.add-headers').click();
                $('#header' + index).val(atob($(this).attr('data-header-content')));
            });
            
            $('#headers-display').modal('toggle');
        });
    };
    
    var handleHeaderRemoveEvent = function()
    {
        $('.delete-tab').unbind("click").on('click',function(e) 
        { 
            e.preventDefault();
            var button = $(this);

            swal({
                title: "Are you sure ?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function()
            {
                var index = button.attr('data-tab-index');
                $("#tab-click-1").click();
                $("#tab-click-" + index).remove();
                $("#tab-click-" + index).parent().remove();   
                $("#tab" + index).remove();
                $('li.tab' + index).first().remove();
                index = $('#headers-tabs').find('.nav-tabs').find('li').size();
                $('#headers-count').html('( ' + (index - 1) + ' header(s) found )');
                window.dispatchEvent(new Event('resize'));
            });
        });
    };
    
    var handlePlaceholderRemoveEvent = function()
    {
        $('.delete-placeholder-tab').unbind("click").on('click',function(e) 
        { 
            e.preventDefault();
            var button = $(this);

            swal({
                title: "Are you sure ?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function()
            {
                var index = button.attr('data-tab-index');
                $("#placeholders-tab-click-1").click();
                $("#placeholders-tab-click-" + index).remove();
                $("#placeholders-tab-click-" + index).parent().remove();   
                $("#placeholders-tab" + index).remove();
                $('#placeholders-tabs li.tab' + index).first().remove();
                index = $('#placeholders-tabs').find('.nav-tabs').find('li').size();
                $('#placeholders-count').html('( ' + (index - 1) + ' placeholder(s) found )');
                window.dispatchEvent(new Event('resize'));
            });
        });
    };
    
    var handleEmailsProcess = function()
    {        
        $('#rcpt-combination').on('switchChange.bootstrapSwitch', function(event, state) 
        { 
            event.preventDefault();

            if(state == true)
            {
                $('#rcpt-rotation').prop('disabled',true);
                return false;
            }
            else
            {
                $('#rcpt-rotation').prop('disabled',false);
                return false;
            }
        });
        
        $('.placeholders-combination').on('switchChange.bootstrapSwitch', function(event, state) 
        { 
            event.preventDefault();
            var target = $(this).closest('.tab-pane').find('.placeholders-rotation').first();
            
            if(state == true)
            {
                target.val('1');
                target.prop('disabled',true);
                return false;
            }
            else
            {
                target.val('1');
                target.prop('disabled',false);
                return false;
            }
        });
    };
    
    var handleServersRefresh = function()
    {
        $('.refresh-accounts').on('click',function(e)
        {
            e.preventDefault();
            
            $('#accounts').html("");
            $('#available-users').html("");
            $('#selected-users').html("");
            $('#accounts').change();
            $('#available-users').change();
            $('#selected-users').change();

            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'GsuiteApi',
                'action' : 'getAccounts',
                'parameters' : 
                {
                    //'type' : type
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json', 
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
					//console.log(result);
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var accounts = result['data']['accounts'];
                            
                            for (var i in accounts) 
                            {
								$('#accounts').append("<option value='" + accounts[i]['id'] + "'>" + accounts[i]['account_name'] + "</option>");
                            }
                            
                            $('#accounts').change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
        
        $('#isps,#vmta-send-type').on('change',function()
        {
            var accounts = $('#accounts').val();
            $('.refresh-accounts').click();
            $('#accounts').val(accounts);
            $('#accounts').change();
        });
    };
    
    var handleServersChange = function()
    {
        $('#accounts').on('change',function()
        {
            var accountIds = $(this).val();
            var ispId = $('#isps').val();
            
            $('#available-users').html("");
            $('#selected-users').html("");
            $('#available-users').change();
            $('#selected-users').change();
            
            if(accountIds == null || accountIds == undefined)
            {
                return false;
            }
            
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'GsuiteApi',
                'action' : 'getUsers',
                'parameters' : 
                {
                    'account-ids' : accountIds,
                    'isp-id' : ispId
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json', 
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
							var gsuiteUsers = result['data']['gsuite-users'];

							for (var i in gsuiteUsers) 
							{
								$('#available-users').append("<option value='" + gsuiteUsers[i]['account_id'] + "|" + gsuiteUsers[i]['id'] + "' data-account-id='" + gsuiteUsers[i]['account_id'] + "' data-email='" + gsuiteUsers[i]['email'] + "'> " + gsuiteUsers[i]['email'] + "</option>");
							}
                            
                            $('#available-users option').each(function(){
                                $(this).prop('selected',true);
                            });
                            
                            $('#available-users').change();
                            
                            $('.move-selected-emails[data-from=available-users]').click();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
        
        $('#selected-users').change(function(){
            handleSendStatistics();
        });
    };
    
    var handleAffiliateNetworksChange = function()
    {
        $('#affiliate-networks').on('change',function()
        {
            var affiliateNetworkId = $(this).val();
            
            $('#offers').html("");
            $('#offers').selectpicker('refresh');
            $('#offers').change();
            
            if(affiliateNetworkId == null || affiliateNetworkId <= 0 || affiliateNetworkId == undefined)
            {
                return false;
            }
            
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'Production',
                'action' : 'getOffers',
                'parameters' : 
                {
                    'affiliate-network-id' : affiliateNetworkId
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var offers = result['data']['offers']; 
                            
                            for (var i in offers) 
                            {
                                $('#offers').append("<option value='" + offers[i]['id'] + "'>(" + offers[i]['production_id'] + ") " + offers[i]['name'] + "</option>");
                            }
                            
                            $('#offers').selectpicker('refresh');
                            $('#offers').change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
    };
    
    var handleOffersChange = function()
    {
        $('#offers').on('change',function()
        {
            var offerId = $(this).val();
            
            $('#from-names').html("");
            $('#from-names').selectpicker('refresh');
            $('#from-names').change();
            
            $('#subjects').html("");
            $('#subjects').selectpicker('refresh');
            $('#subjects').change();
                            
            $('#creatives').html("");
            $('#creatives').selectpicker('refresh');
            $('#creatives').change();
            
            if(offerId == null || offerId <= 0 || offerId == undefined)
            {
                return false;
            }
            
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'Production',
                'action' : 'getOfferDetails',
                'parameters' : 
                {
                    'offer-id' : offerId
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var froms = result['data']['from-names'];
                            
                            for (var i in froms) 
                            {
                                $('#from-names').append("<option value='" + froms[i]['id'] + "'>" + froms[i]['value'] + "</option>");
                            }
                            
                            var subjects = result['data']['subjects'];
                            
                            for (var i in subjects) 
                            {
                                $('#subjects').append("<option value='" + subjects[i]['id'] + "'>" + subjects[i]['value'] + "</option>");
                            }
                            
                            var creatives = result['data']['creatives'];
                            
                            for (var i in creatives) 
                            {
                                $('#creatives').append("<option value='" + creatives[i]['id'] + "'>" + creatives[i]['name'] + "</option>");
                            }
                            
                            $('#from-names').selectpicker('refresh');
                            $('#from-names').change();
                            
                            $('#subjects').selectpicker('refresh');
                            $('#subjects').change();
                            
                            $("#creatives").val($("#creatives > option:nth-child(2)").val()).selectpicker('refresh');
                            $('#creatives').selectpicker('refresh');
                            $('#creatives').change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
    };
    
    var handleCreativesChange = function()
    {
        $('#creatives').on('change',function()
        {
            var creativeId = $(this).val();
            var linkType = $('#link-type').val();
            
            if(creativeId == null || creativeId <= 0 || creativeId == undefined)
            {
                return false;
            }
            
            $("#body").val('');
            $("#body").change();
                            
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'Production',
                'action' : 'getCreativeDetails',
                'parameters' : 
                {
                    'creative-id' : creativeId
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var creative = result['data']['creative'];
                            
                            // check for open tracking 
                            if($('#track-opens').val() == 'enabled')
                            {
                                if(linkType == 'routing-gcloud' || linkType == 'routing-bitly' || linkType == 'routing-tinyurl' 
                                || linkType == 'attr-gcloud'  || linkType == 'attr-bitly' || linkType == 'attr-tinyurl')
                                {
                                    creative += "<img alt='' src='[short_open]' width='1px' height='1px' style='visibility:hidden'/>";
                                }
                                else
                                {
                                    creative += "<img alt='' src='http://[domain]/[open]' width='1px' height='1px' style='visibility:hidden'/>";
                                }
                            }
                            
                            $("#body").val(creative);
                            $("#body").change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
        
        // short link change
        $('#link-type').on('change',function()
        {
            var body = $('#body').val();
            var value = $(this).val();

            if(value == 'routing-gcloud' || value == 'routing-bitly' || value == 'routing-tinyurl' 
            || value == 'attr-gcloud'  || value == 'attr-bitly' || value == 'attr-tinyurl')
            {
                body = body.replaceAll('http://[domain]/[open]','[short_open]');
                body = body.replaceAll('http://[domain]/[url]','[short_url]');
                body = body.replaceAll('http://[domain]/[unsub]','[short_unsub]');
                body = body.replaceAll('http://[domain]/[optout]','[short_optout]');

                body = body.replaceAll('http://[static_domain]/[open]','[short_open]');
                body = body.replaceAll('http://[static_domain]/[url]','[short_url]');
                body = body.replaceAll('http://[static_domain]/[unsub]','[short_unsub]');
                body = body.replaceAll('http://[static_domain]/[optout]','[short_optout]');
                
                body = body.replaceAll('http://[placeholder3]/[open]','[short_open]');
                body = body.replaceAll('http://[placeholder3]/[url]','[short_url]');
                body = body.replaceAll('http://[placeholder3]/[unsub]','[short_unsub]');
                body = body.replaceAll('http://[placeholder3]/[optout]','[short_optout]');
                
                body = body.replaceAll('http://[rdns]/[open]','[short_open]');
                body = body.replaceAll('http://[rdns]/[url]','[short_url]');
                body = body.replaceAll('http://[rdns]/[unsub]','[short_unsub]');
                body = body.replaceAll('http://[rdns]/[optout]','[short_optout]');
            } 
            else 
            {
                body = body.replaceAll('[short_open]','http://[domain]/[open]');
                body = body.replaceAll('[short_url]','http://[domain]/[url]');
                body = body.replaceAll('[short_unsub]','http://[domain]/[unsub]');
                body = body.replaceAll('[short_optout]','http://[domain]/[optout]');

                body = body.replaceAll('[short_open]','http://[rdns]/[open]');
                body = body.replaceAll('[short_url]','http://[rdns]/[url]');
                body = body.replaceAll('[short_unsub]','http://[rdns]/[unsub]');
                body = body.replaceAll('[short_optout]','http://[rdns]/[optout]');
            }

            $('#body').val(body);
        });

        // display creative
        $('.display-creative').on('click',function(e)
        {
            e.preventDefault();
            $('#body').change();
            var body = $('#body').val();
            var vmtas = $('#selected-vmtas option:selected');
            
            if($('#static-domain').val() == '[placeholder3]')
            {
                var domains = ($('#placeholder3').size() > 0) ? $('#placeholder3').val().split("\n") : [];
                
                if(domains.length > 0)
                {
                    var domain = domains[Math.floor(Math.random() * domains.length)];
                    body = body.replaceAll('[domain]',domain);
                    body = body.replaceAll('[static_domain]',domain);
                    body = body.replaceAll('[placeholder3]',domain);
                }
            }
            else if($('#static-domain').val() != '[placeholder3]' && $('#static-domain').val() != '[domain]')
            {
                body = body.replaceAll('[static_domain]',$('#static-domain').val());
            }
            else if(vmtas.length > 0)
            {
                body = body.replaceAll('[domain]',vmtas.first().attr('data-rdns'));
                
                var domains = ($('#placeholder3').size() > 0) ? $('#placeholder3').val().split("\n") : [];
                
                if(domains.length > 0)
                {
                    var domain = domains[Math.floor(Math.random() * domains.length)];
                    body = body.replaceAll('[domain]',domain);
                    body = body.replaceAll('[static_domain]',domain);
                    body = body.replaceAll('[placeholder3]',domain);
                }
            }

            $("#creative-frame").css("min-height", ($(window).height() - 200) + "px");
            var frame = document.getElementById('creative-frame');
            frame.contentWindow.document.open();
            frame.contentWindow.document.write("");
            frame.contentWindow.document.close();
            frame.contentWindow.document.open();
            frame.contentWindow.document.write(body);
            frame.contentWindow.document.close();
            
            $('#creative-frame').load(function(){
                $('#creative-loading').hide();
                $(this).show();
            });
            
            $('#creative-display').modal('toggle');
        });
        
        // change-creative-tag
        $('.change-creative-tag').on('click',function(e)
        {
            e.preventDefault();
            var body = $('#body').val();
            
            if($('#static-domain').val() == '[placeholder3]')
            {
                body = body.replaceAll("[domain]",'[placeholder3]');
                body = body.replaceAll("[static_domain]",'[placeholder3]');
            }
            else
            {
                body = body.replaceAll("[domain]",'[static_domain]');
                body = body.replaceAll("[placeholder3]",'[static_domain]');
            }
            
            $('#body').val(body);
            $('#body').change();
        });
        
        // creative crop action
        $('.crop-creative').on('click',function(e) 
        {
            e.preventDefault();
            
            iResponse.blockUI();
            
            // modal content 
            var content = atob("PGRpdiBjbGFzcz0icm93Ij4KICAgICAgICAgICAgICAgICAgICA8ZGl2IGNsYXNzPSJjb2wtbWQtMiI+CiAgICAgICAgICAgICAgICAgICAgICAgIDxkaXYgY2xhc3M9InJvdyI+CiAgICAgICAgICAgICAgICAgICAgICAgICAgICA8ZGl2IGNsYXNzPSJjb2wtbWQtMTIiPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDxkaXYgY2xhc3M9ImZvcm0tZ3JvdXAiPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICA8bGFiZWwgY2xhc3M9ImNvbnRyb2wtbGFiZWwiPkNyb3AgVHlwZTwvbGFiZWw+CiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDxzZWxlY3QgaWQ9ImNyZWF0aXZlLWNyb3AtdHlwZSIgY2xhc3M9ImZvcm0tY29udHJvbCBicy1zZWxlY3QiID4gCiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICA8b3B0aW9uIHZhbHVlPSJjcm9wLWltYWdlcyIgc2VsZWN0ZWQ9InNlbGVjdGVkIj5Dcm9wIGFzIHRocmVlIGltYWdlczwvb3B0aW9uPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgPG9wdGlvbiB2YWx1ZT0iY3JvcC1iYWNrZ3JvdW5kIj5Dcm9wIGFzIHRocmVlIEltYWdlcyBiYWNrZ3JvdW5kIDwvb3B0aW9uPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgPG9wdGlvbiB2YWx1ZT0iY3JvcC1vbmUtYmFja2dyb3VuZCI+Q3JvcCBhcyBvbmUgaW1hZ2UgYmFja2dyb3VuZCA8L29wdGlvbj4KICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDxvcHRpb24gdmFsdWU9ImNyb3AtbWFwIj5Dcm9wIGFzIE1hcDwvb3B0aW9uPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICA8L3NlbGVjdD4KICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICA8L2Rpdj4KICAgICAgICAgICAgICAgICAgICAgICAgICAgIDwvZGl2PgogICAgICAgICAgICAgICAgICAgICAgICAgICAgPGRpdiBjbGFzcz0iY29sLW1kLTEyIj4KICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICA8Yj5PZmZlciBDbGljayBJbWFnZSA6PC9iPiA6IDxzcGFuIGNsYXNzPSJvZmZlci1jbGljay1jcm9wLWNvb3JkIj5JbWFnZSBOb3QgU2V0PC9zcGFuPiA8YnIvPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDxiPk9mZmVyIFVuc3ViIEltYWdlIDo8L2I+IDogPHNwYW4gY2xhc3M9Im9mZmVyLXVuc3ViLWNyb3AtY29vcmQiPkltYWdlIE5vdCBTZXQ8L3NwYW4+IDxici8+CiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgPGI+T2ZmZXIgT3B0T3V0IEltYWdlIDo8L2I+IDogPHNwYW4gY2xhc3M9Im9mZmVyLW9wdG91dC1jcm9wLWNvb3JkIj5JbWFnZSBOb3QgU2V0PC9zcGFuPiA8YnIvPgogICAgICAgICAgICAgICAgICAgICAgICAgICAgPC9kaXY+CiAgICAgICAgICAgICAgICAgICAgICAgIDwvZGl2PgogICAgICAgICAgICAgICAgICAgIDwvZGl2PgogICAgICAgICAgICAgICAgICAgIDxkaXYgaWQ9ImNyZWF0aXZlLWNyb3AtaW1hZ2UtY29udGFpbmVyIiBjbGFzcz0iY29sLW1kLTEwIj4KICAgICAgICAgICAgICAgICAgICAgICAgPGRpdiBpZD0iY3JlYXRpdmUtY3JvcC1sb2FkaW5nIj5Mb2FkaW5nIC4uLi48L2Rpdj4KICAgICAgICAgICAgICAgICAgICAgICAgPGNlbnRlcj48aW1nIGlkPSJjcmVhdGl2ZS1jcm9wLWltYWdlIiBzcmM9IiIgYWx0PSIiIGNsYXNzPSJpbWctcmVzcG9uc2l2ZSIvPjwvY2VudGVyPgogICAgICAgICAgICAgICAgICAgIDwvZGl2PgogICAgICAgICAgICAgICAgPC9kaXY+");
            
            // empty last results
            $('#creative-crop .modal-body').html("");
            $(".offer-click-crop").attr('data-crop-x',"0");
            $(".offer-click-crop").attr('data-crop-y',"0");
            $(".offer-click-crop").attr('data-crop-w',"0");
            $(".offer-click-crop").attr('data-crop-h',"0");
            $(".offer-unsub-crop").attr('data-crop-x',"0");
            $(".offer-unsub-crop").attr('data-crop-y',"0");
            $(".offer-unsub-crop").attr('data-crop-w',"0");
            $(".offer-unsub-crop").attr('data-crop-h',"0");
            $(".offer-optout-crop").attr('data-crop-x',"0");
            $(".offer-optout-crop").attr('data-crop-y',"0");
            $(".offer-optout-crop").attr('data-crop-w',"0");
            $(".offer-optout-crop").attr('data-crop-h',"0");
 
            var body = $('#body').val();
            var vmtas = $('#selected-vmtas option:selected'); 
            
            if($('#static-domain').val() == '[placeholder3]')
            {
                var domains = ($('#placeholder3').size() > 0) ? $('#placeholder3').val().split("\n") : [];
                
                if(domains.length > 0)
                {
                    var domain = domains[Math.floor(Math.random() * domains.length)];
                    body = body.replaceAll('[domain]',domain);
                    body = body.replaceAll('[static_domain]',domain);
                    body = body.replaceAll('[placeholder3]',domain);
                }
            }
            else if($('#static-domain').val() != '[placeholder3]' && $('#static-domain').val() != '[domain]')
            {
                body = body.replaceAll('[static_domain]',$('#static-domain').val());
            }
            else if(vmtas.length > 0)
            {
                body = body.replaceAll('[domain]',vmtas.first().attr('data-rdns'));
                
                var domains = ($('#placeholder3').size() > 0) ? $('#placeholder3').val().split("\n") : [];
                
                if(domains.length > 0)
                {
                    var domain = domains[Math.floor(Math.random() * domains.length)];
                    body = body.replaceAll('[domain]',domain);
                    body = body.replaceAll('[static_domain]',domain);
                    body = body.replaceAll('[placeholder3]',domain);
                }
            }

            var data = 
            { 
                'controller' : 'Production',
                'action' : 'captureCreative',
                'parameters' : 
                {
                    'creative' : body
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];
                        var jCropApi;
                        
                        if(status == 200)
                        {
                            $('#creative-crop .modal-body').html(content);
                            $('#creative-crop-loading').hide();
                            $('#creative-crop-image').attr('src',result['data']['url']);
                            
                            $('#creative-crop-image').Jcrop({
                                boxWidth: ($(window).width() - 300),
                                boxHeight: ($(window).height() - 200)
                            },function(){ jCropApi = this;});
                            
                            $('#creative-crop').modal('toggle');
                            
                            $('#creative-crop .offer-click-crop').on('click',function(e)
                            {
                                e.preventDefault();
                                var c = jCropApi.tellSelect();
                                $(this).attr('data-crop-x',Math.round(c.x));
                                $(this).attr('data-crop-y',Math.round(c.y));
                                $(this).attr('data-crop-w',Math.round(c.w));
                                $(this).attr('data-crop-h',Math.round(c.h));
                                $('.offer-click-crop-coord').html('Image Set .');
                            });
                            
                            $('#creative-crop .offer-unsub-crop').on('click',function(e)
                            {
                                e.preventDefault();
                                var c = jCropApi.tellSelect();
                                $(this).attr('data-crop-x',Math.round(c.x));
                                $(this).attr('data-crop-y',Math.round(c.y));
                                $(this).attr('data-crop-w',Math.round(c.w));
                                $(this).attr('data-crop-h',Math.round(c.h));
                                $('.offer-unsub-crop-coord').html('Image Set .');
                            });
                            
                            $('#creative-crop .offer-optout-crop').on('click',function(e)
                            {
                                e.preventDefault();
                                var c = jCropApi.tellSelect();
                                $(this).attr('data-crop-x',Math.round(c.x));
                                $(this).attr('data-crop-y',Math.round(c.y));
                                $(this).attr('data-crop-w',Math.round(c.w));
                                $(this).attr('data-crop-h',Math.round(c.h));
                                $('.offer-optout-crop-coord').html('Image Set .');
                            });
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown)
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });    
        
        $('.start-creative-crop').on('click',function(e) 
        {
            e.preventDefault();
            
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'Production',
                'action' : 'cropCreative',
                'parameters' : 
                {
                    'src' : $('#creative-crop-image').attr('src'),
                    'type' : $('#creative-crop-type').val(),
                    'offer-click-crop' : 
                    {
                        'x' : $('.offer-click-crop').attr('data-crop-x'),
                        'y' : $('.offer-click-crop').attr('data-crop-y'),
                        'w' : $('.offer-click-crop').attr('data-crop-w'),
                        'h' : $('.offer-click-crop').attr('data-crop-h')
                    },
                    'offer-unsub-crop' : 
                    {
                        'x' : $('.offer-unsub-crop').attr('data-crop-x'),
                        'y' : $('.offer-unsub-crop').attr('data-crop-y'),
                        'w' : $('.offer-unsub-crop').attr('data-crop-w'),
                        'h' : $('.offer-unsub-crop').attr('data-crop-h')
                    },
                    'offer-optout-crop' : 
                    {
                        'x' : $('.offer-optout-crop').attr('data-crop-x'),
                        'y' : $('.offer-optout-crop').attr('data-crop-y'),
                        'w' : $('.offer-optout-crop').attr('data-crop-w'),
                        'h' : $('.offer-optout-crop').attr('data-crop-h')
                    }
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];
                        
                        if(status == 200)
                        {
                            var creative = result['data']['creative'];
                            
                            // check for open tracking 
                            if($('#track-opens').val() == 'enabled')
                            {
                                if($('#url-shortening').val() != '' && $('#url-shortening').val() != undefined && $('#url-shortening').val() != 'none')
                                {
                                    creative += "<img alt='' src='[short_open]' width='1px' height='1px' style='visibility:hidden'/>";
                                }
                                else
                                {
                                    creative += "<img alt='' src='http://[domain]/[open]' width='1px' height='1px' style='visibility:hidden'/>";
                                }
                            }
                            
                            $("#body").val(creative);
                            $("#body").change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                        
                        $('#creative-crop').modal('toggle');
                        $('#creative-crop-type').val('crop-images');
                        $('.offer-click-crop-coord').html('Image Not Set');
                        $('.offer-unsub-crop-coord').html('Image Not Set');
                        $('.offer-optout-crop-coord').html('Image Not Set');
                        iResponse.unblockUI();
                    }
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
        
        $('.upload-negative').on('click',function(e) { e.preventDefault(); $('#negative-file').click(); });

        $('#negative-file').on('change',function()
        {
            if($(this).val() == undefined || $(this).val() == '')
            {
                iResponse.blockUI();
            
                var data = 
                { 
                    'controller' : 'Production',
                    'action' : 'deleteNegative',
                    'parameters' : 
                    {
                        'negative-file' : $('#negative-path').val()
                    }
                };

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
                    async: SendProcessGsuite.async,
                    success:function(result) 
                    {
                        if(result != false)
                        {
                            var status = result['status'];

                            if(status == 200)
                            {
                                $('#negative-path').val('');
                                $('#body-label').html('Email Body');
                                iResponse.alertBox({title: result['message'], type: "success", allowOutsideClick: "true", confirmButtonClass: "btn-primary"});
                            }
                            else
                            {
                                iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                            }
                        }

                        iResponse.unblockUI();
                    },
                    error: function (jqXHR, textStatus, errorThrown) 
                    {
                        iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        iResponse.unblockUI();
                    }
                });
            } 
            else
            {
                // get the form data 
                var formData = new FormData();               
                formData.append('controller','Production');
                formData.append('action','uploadNegative');
                formData.append('negative-file',$('#negative-file').prop('files')[0]);
                
                // upload file
                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : formData,
                    dataType : 'JSON',
                    async: SendProcessGsuite.async,
                    processData: false,
                    contentType: false,
                    cache: false,
                    success:function(result) 
                    {
                        if(result != false)
                        {
                            var status = result['status'];

                            if(status == 200)
                            {
                                $('#negative-path').val(result['data']['negative-file']);
                                $('#body-label').html('Email Body ( Negative File Uploaded ! Do not forget [negative] ) <a class="tooltips remove-negative" data-container="body" data-placement="top" data-original-title="Remove Negative" title="Remove Negative" href="javascript:;" style="color :#525e64;">Remove File</a>');
                                $('.remove-negative').unbind('click').on('click',function(e) { e.preventDefault(); $('#negative-file').val(''); $('#negative-file').change(); });  
                
                                iResponse.alertBox({title: result['message'], type: "success", allowOutsideClick: "true", confirmButtonClass: "btn-primary"});
                            }
                            else
                            {
                                iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                            }
                        }

                        iResponse.unblockUI();
                    },
                    error: function (jqXHR, textStatus, errorThrown) 
                    {
                        iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        iResponse.unblockUI();
                    }
                });
            }
        });
    };
    
    var handleEmailsLists = function()
    {
        $(".refresh-data-lists").on('click',function(e)
        {
            e.preventDefault();
            
            var isp = $("#isps").val();
            var offerId = $("#offers").val();
            var dataProvidersIds = $("#data-providers-ids").val();
            var countries = $("#countries").val();
            var verticals = $("#verticals").val();
         
            // clean last results
            $("#data-lists").html('');
            $('#data-lists-sum').html('( 0 Email List(s) Selected  , 0 Emails Selected )');
            
            if((isp == undefined || isp == '' || isp <= 0) && (dataProvidersIds == undefined || dataProvidersIds == '' || dataProvidersIds <= 0) && (countries == undefined || countries == '' || countries == null))
            {
                return false;
            }

            var data = 
            { 
                'controller' : 'Production',
                'action' : 'getEmailsLists',
                'parameters' : 
                {
                    'offer-id' : offerId,
                    'isp-id' : isp,
                    'data-providers-ids' : dataProvidersIds,
                    'countries' : countries,
                    'verticals' : verticals,
                    'filters' : {
                        'fresh' : $('#fresh-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'clean' : $('#clean-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'openers' : $('#openers-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'clickers' : $('#clickers-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'unsubs' : $('#unsubs-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'optouts' : $('#optouts-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'leaders' : $('#leaders-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'seeds' : $('#seeds-filter').bootstrapSwitch('state') == true ? 'enabled' : 'disabled',
                        'offer-id' : $('#offers').val()
                    }
                }
            };

            iResponse.blockUI({ target: '#data-lists' });
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var lists = result['data']['lists'];

                            for (var i in lists) 
                            { 
                                $("#data-lists").append('<div class="row data-lists-row" style="margin-left: -5px;border-bottom: 1px #ccc solid;height: 35px !important;"> <div class="col-md-12" style="height: 100%;"> <div class="form-group" style="margin-top: 6px;"> <label class="control-label" style="margin-top: 3px;">' + lists[i]['id'] + ' - ( ' + lists[i]['provider'] + ' ) ' + lists[i]['name'] + ' ( Initial Count : ' + lists[i]['total-count'] + ' , <span style="color:#2ab4c0" id="data-list-count-' + lists[i]['id'] + '">Filtered Count : ' + lists[i]['available-count'] + '</span>) </label> <div style="float: right;"> <input id="data-list-' + lists[i]['id'] + '" name="lists[]" type="checkbox" class="make-switch data-list-switch" data-size="mini" data-on-text="<i class=\'fa fa-check\'></i>" data-off-text="<i class=\'fa fa-times\'></i>" value="' + lists[i]['id'] + '" data-list-count="' + lists[i]['total-count'] + '"> </div> </div> </div> </div>');
                            }
                            
                            // reinit switch
                            $('.make-switch').bootstrapSwitch();
                            
                            // recall the switch event
                            handleEmailsListsChange();
                            
                            iResponse.unblockUI('#data-lists'); 
                            
                            // handle calcul
                            data['action'] = 'getEmailsListsCounts';
                            
                            $.ajax({
                                type: 'POST',
                                url: iResponse.getBaseURL() + '/api.json',
                                data : data,
                                dataType : 'JSON',
                                async: true,
                                success:function(result) 
                                {
                                    if(result != false)
                                    {
                                        var status = result['status'];

                                        if(status == 200)
                                        {
                                            var lists = result['data']['lists'];

                                            for (var i in lists) 
                                            { 
                                                $('#data-list-' + lists[i]['id']).attr('data-list-count',lists[i]['available-count']);
                                                $('#data-list-count-' + lists[i]['id']).html('Filtered Count : ' + lists[i]['available-count']);
                                            }
                                            
                                            // recall the switch event
                                            handleEmailsListsChange();
                                        }
                                        else
                                        {
                                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                                        }
                                    }
                                },
                                error: function (jqXHR, textStatus, errorThrown) 
                                {
                                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                                }
                            }); 
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI('#data-lists');
                }
            }); 
        });
    };
    
    var handleEmailsListsChange = function()
    {
        $('.data-list-switch').on('switchChange.bootstrapSwitch', function () 
        {
            dataCountHandler();
            handleSendStatistics();
        });

        $('#data-count').on('keyup',function(){
            handleSendStatistics();
        });
    };
    
    var dataCountHandler = function()
    {
        var lists = 0;
        var count = 0;
        
        $('.data-list-switch').each(function()
        {
            if($(this).prop('checked') == true)
            {
                count += parseInt($(this).attr('data-list-count'));
                lists++;
            }
        });

        $('#data-lists-sum').html('( ' + lists + ' Email List(s) Selected  , ' + count + ' Emails Selected )');
        $('#data-lists-sum').attr('data-actual-count',count);
        $('#data-count').val(count);
    };
    
    var handleListsSelection = function()
    {
        $('.deselect-all-lists').on('click',function(){
            $('.data-list-switch').each(function()
            {
                $(this).bootstrapSwitch('state',false,false);
            });
        });
        
        $('.select-all-lists').on('click',function(){
            $('.data-list-switch').each(function()
            {
                $(this).bootstrapSwitch('state',true,false);
            });
        });
    };
    
    var handleSendStatistics = function()
    {
        if($('#accounts').val() != null && $('#accounts').val().length && $('#selected-users').val() != null && $('#selected-users').val().length)
        {
            var fullCount = parseInt($('#data-lists-sum').attr('data-actual-count'));
            var offsetCount = parseInt($('#data-count').val());
            var count =  (offsetCount > fullCount) ? fullCount : offsetCount;
            //var limit = ($('#emails-split-type').val() == 'servers') ? Math.ceil(count / $('#servers').val().length) : Math.ceil(count / $('#selected-vmtas').val().length);
            var limit = Math.ceil(count / $('#selected-users').val().length);
            
            $("#send-stats").html('');
            
            $('#accounts option').each(function()
            {
                if($(this).is(':selected'))
                {
                    //var dataDuplicate = parseInt($('#data-duplicate').val());
                    var usersCount = $('#selected-users option:selected[data-account-id=' + $(this).attr('value') + ']').length;
                    //var serverLimit = ($('#emails-split-type').val() == 'servers') ? limit * dataDuplicate : limit * vmtasCount * dataDuplicate;
                    var accountLimit =  limit * usersCount;
                    $("#send-stats").append('<div class="row" style="margin-left: -5px;border-bottom: 1px #ccc solid;height: 35px !important;"> <div class="col-md-12" style="height: 100%;"> <div class="form-group" style="margin-top: 6px;"> <label class="control-label" style="margin-top: 3px;">Account : ' + $(this).html() + ' => ' + usersCount + ' User(s) / ' + accountLimit + ' Email(s)</label>  </div> </div> </div>');
                }
            });
        }
    }
    
    var handleScheduleDrops = function()
    {
        if (jQuery().datepicker) 
        {
            $('.schedule-date-picker').datepicker({
                rtl: false,
                orientation: "left",
                autoclose: true
            });
        }

        $(document).scroll(function(){
            $('#schedule-drop-modal .schedule-date-picker').datepicker('place');
        });
        
        $('.schedule-timepicker').timepicker({
            autoclose: true,
            minuteStep: 1,
            showSeconds: false,
            showMeridian: false
        });

        $('.timepicker').parent('.input-group').on('click', '.input-group-btn', function(e){
            e.preventDefault();
            $(this).parent('.input-group').find('.timepicker').timepicker('showWidget');
        });

        $(document).scroll(function()
        {
            $('#schedule-drop-modal .schedule-timepicker').timepicker('place');
        });
            
        $('.prepare-schedule-drop-trigger').on('click',function(e)
        {
            e.preventDefault();
            $('#schedule-drop-modal').modal('toggle');
        });
        
        $('#schedule-drop-trigger').on('click',function(e)
        {
            e.preventDefault();
            $('#schedule-drop-modal').modal('toggle');
            
            var scheduleTime = $('#schedule-time').val() + ' ' + $('#schedule-date').val();
            submitForm('Drop',scheduleTime);
        });
    };
    
    var submitForm = function(type,scheduleTime)
    {
        if(type != 'Drop')
        {
            proceedSend(type,null);
        }
        else
        {
            var offer = $('#offers').val();
            
            if(offer == undefined || offer == '')
            {
                iResponse.alertBox({title: "Please select an offer !", type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'Production',
                'action' : 'checkForSuppression',
                'parameters' : 
                {
                    'offer-id' : offer
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var valid = result['data']['valid']; 
                            
                            if(valid == true)
                            {
                                swal({
                                    title: scheduleTime != null && scheduleTime != undefined ? "You're About To Procceed a Scheduled Drop At " + scheduleTime + "!" : "You're About To Procceed a Drop !",
                                    text: "Are you sure ?",
                                    type: "warning",
                                    showCancelButton: true,
                                    closeOnConfirm: true,
                                    showLoaderOnConfirm: true
                                }, 
                                function ()
                                {
                                    proceedSend(type,scheduleTime);
                                });
                            }
                            else
                            {
                                swal({
                                    title: "You should run suppression process on this offer !",
                                    text: "Are you sure you want to continue ?",
                                    type: "warning",
                                    showCancelButton: true,
                                    closeOnConfirm: true,
                                    showLoaderOnConfirm: true,
                                    confirmButtonClass:"btn-danger"
                                }, 
                                function ()
                                {
                                    proceedSend(type,scheduleTime);
                                });
                            }
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        }
    };
    
    var proceedSend = function(type,scheduleTime)
    {
        // get the form data 
        var formData = new FormData($("#send-process-form")[0]);
        
        // append class & method
        formData.append('controller','GsuiteApi');
        formData.append('action','proceedSend');

        // check for from name 
        if($('#from-names').val() != null && $('#from-names').val() != undefined && $('#from-names').val() != '')
        {
            var fromName  = $("option:selected",'#from-names').html().replace(/(\r\n|\n|\r)/gm,"");
            var fromEncoding = $("#from-names-encoding").val();
			
			var fromNameText = $("#from-name-text").val();
			var from_ok;
			
            if(fromNameText == undefined || fromNameText == null || fromNameText == ''){
                from_ok = fromName;
            } else {
                from_ok = fromNameText;
            }
 
            if(fromEncoding == 'b64')
            {
                //fromName = "=?UTF-8?B?" + btoa(fromName) +  "?=";
                from_ok = "=?UTF-8?B?" + btoa(from_ok) +  "?=";
            }
            else if(fromEncoding == 'uni')
            {
                //fromName = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(fromName).replaceAll(" ",'=') +  "?=";
                from_ok = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(from_ok).replaceAll(" ",'=') +  "?=";
            }

            //formData.append('from-name',fromName);
            formData.append('from-name',from_ok);
        }
        
        // check for subject
        if($('#subjects').val() != null && $('#subjects').val() != undefined && $('#subjects').val() != '')
        {
            var subject  = $("option:selected",'#subjects').html().replace(/(\r\n|\n|\r)/gm,"");
            var subjectEncoding = $("#subjects-encoding").val();
			
			var subjectText = $("#subject-text").val();
            var subject_ok;
			
            if(subjectText == undefined || subjectText == null || subjectText == ''){
                subject_ok = subject;
            } else {
                subject_ok = subjectText;
            }

            if(subjectEncoding == 'b64')
            {
                //subject = "=?UTF-8?B?" + btoa(subject) +  "?=";
                subject_ok = "=?UTF-8?B?" + btoa(subject_ok) +  "?=";
            }
            else if(subjectEncoding == 'uni')
            {
                //subject = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(subject).replaceAll(" ",'=') +  "?=";
                subject_ok = "=?UTF-8?Q?=" + iResponse.encodeToUnicode(subject_ok).replaceAll(" ",'=') +  "?=";
            }

            //formData.append('subject',subject);
            formData.append('subject',subject_ok);
        }
        
        // get send type 
        //var mtaSmtpType = $('#smtp-mta-switcher').bootstrapSwitch('state') == true ? 'mta' : 'smtp';
        
        // add some other data
        //formData.append('smtp-mta-type',mtaSmtpType);
        formData.append('type',type);
        
        if(scheduleTime != null && scheduleTime != undefined)
        {
            formData.append('schedule-time',scheduleTime);
        }
        
        formData.append('data-actual-count',$('#data-lists-sum').attr('data-actual-count'));

        // placeholders combinations
        $('.placeholders-combination').each(function(){
            formData.append('placeholders-combinations[]',$(this).bootstrapSwitch('state'));
        });
        
        // placeholders rotations
        $('.placeholders-rotation').each(function(){
            
            if($(this).prop('disabled'))
            {
                formData.append('placeholders-rotations[]',1);
            }
            else
            {
                formData.append('placeholders-rotations[]',$(this).val());
            }
        });
        
        $.ajax(
        {
            type: 'POST',
            url: iResponse.getBaseURL() + '/api.json',
            data : formData,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'JSON',
            success : function(result) 
            {
                if(result != false)
                {
                    var status = result['status'];

                    if(status == 200)
                    {
                        iResponse.alertBox({title: result['message'], type: "success", allowOutsideClick: "true", confirmButtonClass: "btn-primary"});
                    }
                    else
                    {
                        iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    }
                }
            },
            error: function(jqXHR, textStatus, errorThrown) 
            {
               iResponse.alertBox({title:textStatus + ' : ' + errorThrown,type:"error",allowOutsideClick:"true",confirmButtonClass:"btn-danger"});
            }
        }); 
    };
    
    var handleProcessServers = function()
    {
        $('#' + ((iResponse.getCurrentURL().indexOf('-drops') > 0) ? 'drops' : 'tests') + '-processes').on('click','.show-process-servers',function(e) 
        {
            e.preventDefault();
            var id = $(this).attr('data-id');
            var type = $(this).attr('data-type');

            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'GsuiteApi',
                'action' : 'getProcessAccounts',
                'parameters' : 
                {
                    'type' : type,
                    'id' : id
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            $("#servers-names .modal-title").html('Process Accounts List');
                            $("#servers-names .servers-names-container").html(result['data']['servers']);
                            $("#servers-names").modal('toggle');
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }

                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
    };
    
    var handleProcessLists = function()
    {
        $('#' + ((iResponse.getCurrentURL().indexOf('-drops') > 0) ? 'drops' : 'tests') + '-processes').on('click','.show-process-lists',function(e)
        {
            e.preventDefault();
            var id = $(this).attr('data-id');
            var type = $(this).attr('data-type');

            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'GsuiteApi',
                'action' : 'getProcessLists',
                'parameters' : 
                {
                    'type' : type,
                    'id' : id
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var title = type == 'drop' ? 'Mta Drops Data Lists' : 'Mta Tests Data Lists';
                            $("#data-lists .modal-title").html(title);
                            $("#data-lists .data-lists-container").html(result['data']['lists']);
                            $("#data-lists").modal('toggle');
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }

                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        });
    };

    var handleProcessActions = function()
    {
        $('.execute-process-actions').on('click',function(event)
        {
            event.preventDefault();
            
            var target = $(this).attr('data-target');
            var type = $(this).attr('data-type');
            var action = $(this).attr('data-action-type');
            var processesIds = [];
            var i = 0;
            
            $('#' + target + ' .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    processesIds[i] = $(this).val();
                    i++;
                }
            });
            
            if(processesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one process !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            swal({
                title: "Are you sure ?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function()
            {
                var data = 
                { 
                    'controller' : 'GsuiteApi',
                    'action' : 'executeProcessAction',
                    'parameters' : 
                    {
                        'type' : type,
                        'action' : action,
                        'processes-ids' : processesIds
                    }
                };

                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
                    async: SendProcessGsuite.async,
                    success:function(result) 
                    {
                        if(result != false)
                        {
                            var status = result['status'];

                            if(status == 200)
                            {
                                iResponse.alertBox({title: result['message'], type: "success", allowOutsideClick: "true", confirmButtonClass: "btn-primary"});
                                
                                // refresh table 
                                $('.filter-submit').click();
                            }
                            else
                            {
                                iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                            }
                        }

                        iResponse.unblockUI();
                    },
                    error: function (jqXHR, textStatus, errorThrown) 
                    {
                        iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        iResponse.unblockUI();
                    }
                }); 
            });
        });
    };
    
    var handleProcessDetails = function()
    {
        $('.show-process-details').on('click',function(event)
        {
            event.preventDefault();
            
            var target = $(this).attr('data-target');
            var type = $(this).attr('data-type');

            $('#' + target + ' .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    var win = window.open(iResponse.getBaseURL() + '/gsuite/process-details/' + type + '/' + $(this).val() + '.html', type + '_' + $(this).val());
                    
                    if (win) 
                    {
                        win.focus();
                    } 
                    else
                    {
                        alert('Please allow popups for this website');
                    }
                }
            });
        });
    };
    
    var handleProcessResend = function()
    {
        $('.resend-process').on('click',function(event)
        {
            event.preventDefault();
            
            var target = $(this).attr('data-target');
            var type = $(this).attr('data-type');

            $('#' + target + ' .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    var win = window.open(iResponse.getBaseURL() + '/gsuite/send-process/' + type + '/' + $(this).val() + '.html', type + '_' + $(this).val());
                    
                    if (win) 
                    {
                        win.focus();
                    } 
                    else
                    {
                        alert('Please allow popups for this website');
                    }
                }
            });
        });
        
        var processId = parseInt($('#process-id').val());
        var processType = $('#process-type').val();
		
        if(processId > 0)
        {
            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'GsuiteApi',
                'action' : 'getProcess',
                'parameters' : 
                {
                    'process-type' : processType,
                    'process-id' : processId
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                success:function(result) 
                {
					//console.log(result);
                    if(result != false)
                    {
                        var status = result['status']; 
						//console.log(status);

                        if(status == 200)
                        {
                            var process = result['data']['process'];
                            
                            if(process != null)
                            {
                                SendProcessGsuite.async = false;
                                
                                $('#data-providers-ids').val(process['data-providers-ids']).change();
                                $('#isps').val(process['isp-id']).change();
                                //$('#vmta-send-type').val(process['vmta-send-type']).change();

                                // select accounts
                                if(process['accounts'] != null) $('#accounts').val(process['accounts']).change();
                                
                                // select vmtas 
                                if(process['selected-users'] != null)
                                {
                                    $('.move-selected-emails[data-from=selected-users]').click();
                                    $('#available-users').val(process['selected-users']).change();
                                    $('.move-selected-emails[data-from=available-users]').click();
                                }
                                
                                $('#user-rotation').val(process['user-rotation']).change();
                                
                                // select sponsors
                                $('#affiliate-networks').val(process['affiliate-network-id']).change();
                                
                                $('#offers').val(process['offer-id']);
                                $('#offers').selectpicker('refresh');
                                $('#offers').change();
                                
                                $('#creatives').val(process['offer-creative-id']);
                                $('#from-names').val(process['from-name-id']).change();
                                $('#from-names-encoding').val(process['from-names-encoding']).change();
                                $('#subjects').val(process['subject-id']).change();
                                $('#subjects-encoding').val(process['subjects-encoding']).change();
                                
                                // body part
                                $('#static-domain').val(process['static-domain']).change();
                                $('#creatives-content-type').val(process['creative-content-type']).change();
                                $('#creatives-charset').val(process['creative-charset']).change();
                                $('#link-type').val(process['link-type']).change();
                                $('#creatives-content-transfert-encoding').val(process['creative-content-transfert-encoding']).change();
                                $('#body').val(process['body']);
                                
                                // headers part
                                $('#return-path').val(process['return-path']).change();
                                $('#headers-rotation').val(process['headers-rotation']).change();
                                
                                if(process['headers'] != null && process['headers'].length > 0)
                                {
                                    $('#header1').val(process['headers'][0]);
                                    
                                    if(process['headers'].length > 1)
                                    {
                                        for (var i = 1; i < process['headers'].length; i++)
                                        {
                                            $('.add-headers').click();
                                            $('#header' + (i+1)).val(process['headers'][i]);
                                        }
                                    }
                                }
                                
                                // emails and test part 
                                $('#test-threads').val(process['test-threads']).change();
                                $('#batch').val(process['batch']).change();
                                $('#x-delay').val(process['x-delay']).change();
                                
                                if(process['track-opens'] == 'disabled')
                                {
                                    $('#track-opens').val('disabled').change();
                                }
                                else
                                {
                                    $('#track-opens').val('enabled').change();
                                }
                                
                                $('#test-after').val(process['test-after']).change();
                                $('#rcpt-rotation').val(process['rcpt-rotation']).change();
                                
                                if(process['rcpt-combination'] == 'on')
                                {
                                    $('#rcpt-combination').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#rcpt-combination').bootstrapSwitch('state',false);
                                }
                                
                                if(process['rcpts'] != null) $('#rcpts').val(process['rcpts']).change();
                                
                                if(process['placeholders'] != null && process['placeholders'].length > 0)
                                {
                                    $('#placeholder1').val(process['placeholders'][0]);
                                    $('#placeholder-rotation1').val(process['placeholders-rotations'][0]).change();
                                    
                                    if(process['placeholders-combinations'] != undefined && process['placeholders-combinations'].length > 0)
                                    {
                                        if(process['placeholders-combinations'][0] == 'on')
                                        {
                                            $('#placeholder-combination1').bootstrapSwitch('state',true);
                                        }
                                        else
                                        {
                                            $('#placeholder-combination1').bootstrapSwitch('state',false);
                                        }
                                    }
                                           
                                    if(process['placeholders'].length > 1)
                                    {
                                        for (var i = 1; i < process['placeholders'].length; i++)
                                        {
                                            $('.add-placeholders').click();
                                            $('#placeholder' + (i+1)).val(process['placeholders'][i]);
                                            $('#placeholder-rotation' + (i+1)).val(process['placeholders-rotations'][i]).change();
                                            
                                            if(process['placeholders-combinations'] != undefined && process['placeholders-combinations'].length > i)
                                            {
                                                if(process['placeholders-combinations'][i] == 'on')
                                                {
                                                    $('#placeholder-combination' + (i+1)).bootstrapSwitch('state',true);
                                                }
                                                else
                                                {
                                                    $('#placeholder-combination' + (i+1)).bootstrapSwitch('state',false);
                                                }
                                            }
                                        }
                                    }
                                }

                                // data lists part 
                                if(process['countries'] != null) $('#countries').val(process['countries']).change();
                                if(process['verticals'] != null) $('#verticals').val(process['verticals']).change();

                                if(process['fresh-filter'] != null && process['fresh-filter'] == 'on')
                                {
                                    $('#fresh-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#fresh-filter').bootstrapSwitch('state',false);
                                }
                                
                                if(process['clean-filter'] != null && process['clean-filter'] == 'on')
                                {
                                    $('#clean-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#clean-filter').bootstrapSwitch('state',false);
                                }
                                
                                if(process['openers-filter'] != null && process['openers-filter'] == 'on')
                                {
                                    $('#openers-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#openers-filter').bootstrapSwitch('state',false);
                                }
                                
                                if(process['clickers-filter'] != null && process['clickers-filter'] == 'on')
                                {
                                    $('#clickers-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#clickers-filter').bootstrapSwitch('state',false);
                                }
                                
                                if(process['leaders-filter'] != null && process['leaders-filter'] == 'on')
                                {
                                    $('#leaders-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#leaders-filter').bootstrapSwitch('state',false);
                                }
                                
                                if(process['unsubs-filter'] != null && process['unsubs-filter'] == 'on')
                                {
                                    $('#unsubs-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#unsubs-filter').bootstrapSwitch('state',false);
                                }
                                
                                if(process['optout-filter'] != null && process['optout-filter'] == 'on')
                                {
                                    $('#optout-filter').bootstrapSwitch('state',true);
                                }
                                else
                                {
                                    $('#optout-filter').bootstrapSwitch('state',false);
                                }
                                
                                
                                if(process['seeds-filter'] != null && process['seeds-filter'] == 'on')
                                {
                                    $('#seeds-filter').bootstrapSwitch('state',true);
                                }
                                else 
                                {
                                    $('#seeds-filter').bootstrapSwitch('state',false);
                                }
                                
                                // refresh lists 
                                $('.refresh-data-lists').click();
                                
                                // select lists 
                                if(process['lists'] != null)
                                {
                                    for (var i in process['lists'])
                                    {
                                        $('#data-list-' + process['lists'][i]).bootstrapSwitch('state',true);
                                    }
                                }
                                
                                //$('#emails-split-type').val(process['emails-split-type']).change();
                                $('#data-start').val(process['data-start']).change();
                                $('#data-count').val(process['data-count']).change();
                                //$('#data-duplicate').val(process['data-duplicate']).change();

                                SendProcessGsuite.async = true;
                            }
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }
                    
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            });
        }
    };
    
    var handleBouncesLogs = function()
    {
        $('.mta-bounce-logs').unbind("click").on('click',function(e)
        {
            e.preventDefault();
            
            var target = $(this).attr('data-target');
            var processesIds = [];
            var i = 0;
            
            $('#' + target + ' .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    processesIds[i] = $(this).val();
                    i++;
                }
            });
            
            if(processesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one process !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var data = 
            { 
                'controller' : 'Production',
                'action' : 'getMtaBounceLogs',
                'parameters' : 
                {
                    'processes-ids' : processesIds,
                    'process-type' : $(this).attr('data-type')
                }
            };
            
            iResponse.blockUI();

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async: SendProcessGsuite.async,
                timeout: 3600000,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var name = result['data']['name'];
                            var content = result['data']['content'];

                            var a = document.createElement('a');
                            a.href = 'data:text/csv,' +  encodeURIComponent(content);
                            a.target = '_blank';
                            a.download = name;

                            document.body.appendChild(a);
                            a.click();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                    }

                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    iResponse.unblockUI();
                }
            }); 
        });
    };
    
	// FromNames And Subjects Switch Change 
    var handleFromNamesAndSubjectsSwitchEvent = function () 
    {
        $('.toggle-from-subject').on('click',function(){
            var target = $(this).attr('data-target');
            var status = $(this).attr('data-current-status');

            if(status == 'select')
            {
                $('#' + target).siblings('.btn-group').first().css('display','none').hide();
                var value = $('#' + target + ' option:selected').text() == $('#' + target).attr('title') ? '' : $('#' + target + ' option:selected').text();
                $('#' + target + '-text').removeClass('hide').css('display','block').show().val(value);
                $(this).attr('data-current-status','text');
            }
            else
            {
                $('#' + target + '-text').addClass('hide').css('display','none').hide().val('');
                $('#' + target).siblings('.btn-group').first().css('display','block').show();
                $(this).attr('data-current-status','select');
                $('#' + target).change();
            }
        });
    }
	
    var async = true;
 
    return {
        init: function() 
        {
            if(iResponse.getCurrentURL().indexOf('send-process') > 0)
            {
                initPage();
                handleSelects();
                handleCopyingElements();
                handleFilterSelection();
                handleRandomizeLines();
                handleMenuitemsEvent();
				handlePopupMenu();
                handleHeaders();
                handlePlaceholders();
                handleEmailsProcess();
                handleServersRefresh();
                handleServersChange();
                handleAffiliateNetworksChange();
                handleOffersChange();
                handleCreativesChange();
                handleSendStatistics();
                handleEmailsLists();
                handleListsSelection();
                handleProcessResend();
                handleTinyMCE();
                handleScheduleDrops();
                handleFromNamesAndSubjectsSwitchEvent();
            }
            else
            {
                handleProcessServers();
                handleProcessLists();
                handleProcessActions();
                handleProcessDetails();
                handleProcessResend();
                handleBouncesLogs();
            }
        }
    };
}();

// initialize and activate the script
$(function(){ SendProcessGsuite.init(); });
