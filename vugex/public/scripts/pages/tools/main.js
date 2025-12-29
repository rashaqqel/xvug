/**
 * @framework       iResponse Framework 
 * @version         2.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            Tools.js	
 */
var Tools = function() 
{    
    var handleMailboxExtractor = function()
    {
        $('#return-type').on('change',function()
        {
            if($(this).val() === 'header-value')
            {
                $('#return-header-key').removeAttr('disabled');
            }
            else
            {
                $('#return-header-key').prop('disabled',true);
            }
        });
        
        $('.filtering-add').on('click',function()
        {
            var template = atob($(this).attr('data-template'));
            var lastIndex = 0;
            
            $('.filters-header-parameter').each(function()
            {
                var i = $(this).attr('data-index');
                
                if(lastIndex < i)
                {
                    lastIndex = i;
                }
            });
            
            lastIndex++;
            
            $('.filtering-container').append(template.replaceAll('data-index="0"','data-index="' + lastIndex + '"'));
            $('select.filters-type').selectpicker('refresh');
            $('#mailboxes').height($('#extractor-params-container').height() - 48);
            
            $('.filtering-remove').unbind("click").on('click',function()
            {
                var element = $(this).closest('.filtering-item');

                swal({
                    title: "Are you sure you want to delete this filter?",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonClass: "btn-danger",
                    confirmButtonText: "Yes",
                    closeOnConfirm: true
                },
                function () 
                {
                    element.remove();
                    $('#mailboxes').height($('#extractor-params-container').height() - 48);
                });
            });
        });
        
        $('.filtering-remove').unbind("click").on('click',function()
        {
            var element = $(this).closest('.filtering-item');

            swal({
                title: "Are you sure you want to delete this filter?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function () 
            {
                element.remove();
                $('#mailboxes').height($('#extractor-params-container').height() - 48);
            });
        });
        
        $('.extract-mailbox').on('click',function()
        {
            var extractType = $(this).attr('data-extract-type');
            var mailboxes = $("#mailboxes").val();
            var folder = $("#folder").val();
            var dateRange = $("#date-range").val();
            var returnType = $("#return-type").val();
            var filterType = $("#filter-type").val();
            var separator = $("#results-separator").val();
            var returnHeaderKey = $('#return-header-key').val();
            var maxEmailsNumber = $('#max-emails-number').val();
            var emailsOrder = $('#emails-order').val();
            
            // delete old results
            $('#results').html('');

            var button = $(this);
            var html = button.html();
            
            if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
            {
                return false;
            }
            
            button.html("<i class='fa fa-spinner fa-spin'></i> Extracting ...");
            button.attr('disabled','disabled');
            
            iResponse.blockUI();
            
            var filters = [];
            var i = 0;
            
            $('.filters-header-parameter').each(function()
            {
                var index = $(this).attr('data-index');
                var filterParameter = $(this).val();
                var filterType = $('.filters-type[data-index="' + index + '"]').val();
                var filterValue = $('.filters-header-value[data-index="' + index + '"]').val();
                filters[i] = {'key' : filterParameter,'condition' : filterType ,'value' : filterValue};
                i++;
            });
            
            var data = 
            { 
                'controller' : 'Tools',
                'action' : 'mailboxExtractor',
                'parameters' : 
                {
                    'mailboxes' : mailboxes,
                    'folder' : folder,
                    'max-emails-number' : maxEmailsNumber,
                    'date-range' : dateRange,
                    'emails-order' : emailsOrder,
                    'return-type' : returnType,
                    'separator' : separator,
                    'return-header-key' : returnHeaderKey,
                    'filter-type' : filterType,
                    'filters' : filters
                }
            };
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                timeout: 3600000,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var results = result['data']['results'];
                            
                            if(extractType === 'file')
                            {
                                var content = '';
                                
                                for (var key in results) 
                                {
                                    content += results[key] + separator + "\n"; 
                                }
                                
                                var a = document.createElement('a');
                                a.href = 'data:text/plain,' +  encodeURIComponent(content);
                                a.target = '_blank';
                                a.download = 'results.txt';

                                document.body.appendChild(a);
                                a.click();
                            }
                            else if(extractType === 'zip')
                            {
                                var zip = new JSZip();
      
                                for (var key in results) 
                                {
                                    zip.file(key + ".txt",results[key] + separator + "\n"); 
                                }
                                
                                zip.generateAsync({type:"blob"}).then(function (blob) { 
                                    saveAs(blob, "results.zip");
                                });
                            }
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                        
                        button.html(html);
                        button.removeAttr('disabled');
                        iResponse.unblockUI();
                    }
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    button.html(html);
                    button.removeAttr('disabled');
                    iResponse.unblockUI();
                }
            });
        });
    };

    var handleMapping = function()
    {
        $('.mapping-delete-all').on('click',function(e)
        {
            e.preventDefault();
            
            swal(
            {
                    title: "Are you sure you want to delete all elements ?",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonClass: "btn-danger",
                    confirmButtonText: "Yes",
                    closeOnConfirm: true
            },
            function () 
            {
                $('.mapping-item').each(function(){
                    if(!$(this).hasClass('first'))
                    {
                        $(this).remove();
                    }
                });
                
                // reset the first map
                $('select.dkim-servers[data-index="0"]').val(null);
                $('select.dkim-servers[data-index="0"]').selectpicker('refresh');
                $('input.dkim-host[data-index="0"]').val(null);
            });
        });
        
        $('.mapping-add').on('click',function()
        {
            var template = atob($(this).attr('data-template'));
            var lastIndex = 0;
            var found = false;
            
            $('input.dkim-selector').each(function()
            {
                var i = parseInt($(this).attr('data-index'));
                
                if(lastIndex < i)
                {
                    lastIndex = i;
                }
                
                found = true;
            });
            
            lastIndex = found == false ? 0 : lastIndex+1;
            $('.mapping-container').append(template.replaceAll('data-index="0"','data-index="' + lastIndex + '"'));
            $('select.dkim-servers[data-index="' + lastIndex + '"]').html($('select.dkim-servers[data-index="0"]').html());
            $('select.dkim-servers[data-index="' + lastIndex + '"]').selectpicker({iconBase:"fa",tickIcon:"fa-check",dropupAuto:false});
            
            $('.mapping-remove').on('click',function()
            {
                var element = $(this).closest('.mapping-item');

                swal({
                    title: "Are you sure you want to delete this element?",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonClass: "btn-danger",
                    confirmButtonText: "Yes",
                    closeOnConfirm: true
                },
                function () 
                {
                    element.remove();
                });
            });
        });  
    };
    
    var handleGenerateDKIM = function()
    {
        $('.generate-dkims').on('click',function(event)
        {
            event.preventDefault();
            
            var button = $(this);
            var html = button.html();
            
            if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
            {
                return false;
            }
            
            $('#dkim-log').val('');
            var mapping = [];
            var i = 0;
            
            $('select.dkim-servers').each(function()
            { 
                var index = parseInt($(this).attr('data-index'));
                var servers = $('select.dkim-servers[data-index="' + index + '"]').val();
                
                if(servers == null || servers == undefined || servers.length == 0)
                {
                    iResponse.alertBox({title: 'There is a server selection missing in map number ' + (index + 1) + ' !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    return false;
                }

                var selector = $('input.dkim-selector[data-index="' + index + '"]').val();
                
                if(selector == null || selector == undefined || selector == '')
                {
                    iResponse.alertBox({title: 'There is a missing selector !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    return false;
                }
                
                var hostname = $('input.dkim-host[data-index="' + index + '"]').val();
                
                if(hostname == null || hostname == undefined || hostname == '')
                {
                    iResponse.alertBox({title: 'There is a missing host !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    return false;
                }
                
                mapping[i] = {
                    'servers' : servers,
                    'hostname' : hostname,
                    'selector' : selector
                };
                
                i++;
            });

            if(mapping != null && mapping.length > 0)
            {
                mapping = btoa(JSON.stringify(mapping));

                // showing the terminal
                button.html("<i class='fa fa-spinner fa-spin'></i> Generating DKIM ...");
                button.attr('disabled','disabled');

                var data = 
                { 
                    'controller' : 'Domains',
                    'action' : 'generateDKIM',
                    'parameters' : 
                    {
                        'mapping' : mapping
                    }
                };

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
                    timeout: 3600000,
                    success:function(result) 
                    {
                        if(result != false)
                        {
                            var status = result['status'];

                            if(status == 200)
                            {
                                $('#dkim-log').val(result['data']['logs']);
                                iResponse.alertBox({title: result['message'], type: "success", allowOutsideClick: "true", confirmButtonClass: "btn-primary"});
                            }
                            else
                            {
                                iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                            }
                        }

                        button.html(html);
                        button.removeAttr('disabled');
                    },
                    error: function (jqXHR, textStatus, errorThrown) 
                    {
                        iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        button.html(html);
                        button.removeAttr('disabled');
                    }
                });
            }
            else
            {
                button.html(html);
                button.removeAttr('disabled');
            }
        });
    };
            
    var handleResetDKIM = function()
    {
        $('.reset-dkims').on('click',function(event)
        {
            event.preventDefault();
            
            var button = $(this);
            var html = button.html();
            
            if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
            {
                return false;
            }
            
            var servers = $('#dkim-servers-reset').val();
                
            if(servers == null || servers == undefined || servers.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one server !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            // showing the terminal
            button.html("<i class='fa fa-spinner fa-spin'></i> Reseting DKIM ...");
            button.attr('disabled','disabled');

            var data = 
            { 
                'controller' : 'Domains',
                'action' : 'resetDKIM',
                'parameters' : 
                {
                    'servers-ids' : servers
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                timeout: 3600000,
                success:function(result) 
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

                    button.html(html);
                    button.removeAttr('disabled');
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
                    iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                    button.html(html);
                    button.removeAttr('disabled');
                }
            });
        });
    };       
          
    var handleAffiliateNetworkChange = function()
    {
        $("#affiliate-networks").on('change',function()
        {
            var affiliateNetworkId = $(this).val();
            
            if(affiliateNetworkId == null || affiliateNetworkId == undefined || affiliateNetworkId == 0)
            {
                return false;
            }
            
            var data = 
            {
                'controller': 'Tools',
                'action': 'getOffers',
                'parameters':
                {
                    'affiliate-network-id' : affiliateNetworkId
                }
            };

            // clean last results
            $("#offers").html('');
            $("#offers").selectpicker('refresh');
            
            iResponse.blockUI();
            
            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async : true,
                timeout: 3600000,
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            var lists = result['data']['offers'];

                            for (var i in lists)
                            {
                                var value = lists[i];
                                $("#offers").append('<option value="'+value['id']+'">(' + value['affiliate_network_name'] + ') ' + value['production_id'] + ' - ' + value['name'] + '</option>');
                            }
                            
                            // update the dropdown
                            $("#offers").selectpicker('refresh');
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
    
    return {
        init: function() 
        {
            handleMailboxExtractor();
            handleMapping();
            handleGenerateDKIM();
            handleResetDKIM();
            handleAffiliateNetworkChange();
        }
    };

}();

// initialize and activate the script
$(function(){ Tools.init(); });
