/**
 * @framework       iResponse Framework 
 * @version         2.0
 * @author          H1 <h1@live.fi>
 * @date            2021
 * @name            AZURE.js	
 */
var Azure = function() 
{
    var getAccountDomains = function()
    {
        $('#accounts').on('change',function()
        {
            var account = $(this).val();
            
            // delete old domains
            $('#azure-domains').html('');
            $('#azure-domains').selectpicker('refresh');
            
            if(account == null || account == undefined || account == '')
            {
                return false;
            }
            
            iResponse.blockUI();
            
            var data =
            { 
                'controller' : 'Azure',
                'action' : 'getAccountDomains',
                'parameters' : 
                {
                    'account' : account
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
                            var domains = result['data']['domains'];
                            
                            for (var i in domains) 
                            {
                                $('#azure-domains').append("<option value='" + domains[i]['id'] + "'>" + domains[i]['value'] + "</option>");
                            }
                            
                            $('#azure-domains').selectpicker('refresh');
                            $('#azure-domains').change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }
                        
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
    };

    var getRegionSizes = function()
    {
        $('#azure-region').on('change',function()
        {
            var region = $(this).val();
            
            // delete old domains
            $('#azure-instance-type').html('');
            $('#azure-instance-type').selectpicker('refresh');
            
            if(region == null || region == undefined || region.length == '')
            {
                iResponse.alertBox({title: 'Please select a region !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }

            iResponse.blockUI();

            var data =
            { 
                'controller' : 'Azure',
                'action' : 'getRegionSizes',
                'parameters' : 
                {
                    'region' : region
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
                            var sizes = result['data']['sizes'];
                            
                            for (var i in sizes) 
                            {
                                $('#azure-instance-type').append("<option value='" + sizes[i] + "'>" + sizes[i] + "</option>");
                            }
                            
                            $('#azure-instance-type').selectpicker('refresh');
                            $('#azure-instance-type').change();
                        }
                        else
                        {
                            iResponse.alertBox({title: result['message'], type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                        }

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
    };

    var handleCreateInstances = function()
    {
        $('.create-azure-instances').on('click',function(evt)
        {
            evt.preventDefault();

            var accountId = $('#azure-account').val();
            var nbInstances = parseInt($("#azure-nb-instances").val());
            var nbIps = parseInt($("#azure-instance-nb-ips").val()); 
            var region = $("#azure-region").val();
            var usePrefixes = $("#use-prefixes").val();
            var domains = $("#azure-domains").val();
            var prefixesLength = $("#prefixes-length").val();
            var enableCrons = $("#enable-crons").is(':checked') ? 'enabled' : 'disabled';
            var instanceType = $("#azure-instance-type").val();
            
            if(accountId == null || accountId == undefined || accountId == 0)
            {
                iResponse.alertBox({title: 'Please select an account !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            if(nbInstances == null || nbInstances == undefined || nbInstances == 0)
            {
                iResponse.alertBox({title: 'Please enter a number of instances to create !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            if(nbIps == null || nbIps == undefined || nbIps == 0)
            {
                iResponse.alertBox({title: 'Please enter a number of private ips to assign !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }

            if(region == null || region == undefined || region == '')
            {
                iResponse.alertBox({title: 'Please select a region !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            if(instanceType == null || instanceType == undefined)
            {
                iResponse.alertBox({title: 'Please select a type of instances !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }

            var button = $(this);
            var html = button.html();

            if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
            {
                return false;
            }

            button.html("<i class='fa fa-spinner fa-spin'></i> Starting ...");
            button.attr('disabled','disabled');

            iResponse.blockUI();

            var data = 
            { 
                'controller' : 'Azure',
                'action' : 'createInstances',
                'parameters' : 
                {
                    'account-id' : accountId,
                    'nb-of-instances' : nbInstances,
                    'nb-of-ips' : nbIps,
                    'region' : region,
                    'domains' : domains,
                    'enable-crons' : enableCrons,
                    'instance-type' : instanceType,
                    'use-prefixes' : usePrefixes,
                    'prefixes-length' : prefixesLength
                    
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async : false,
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

                    // refresh table 
                    $('.filter-submit').click();
                        
                    button.html(html);
                    button.removeAttr('disabled');
                    iResponse.unblockUI();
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
        
        $("#use-prefixes").on('change',function()
        {
            if($(this).val() == 'enabled')
            {
                $('#prefixes-length').removeAttr('disabled').selectpicker('refresh');
            }
            else
            {
                $('#prefixes-length').prop('disabled',true).selectpicker('refresh');
            }
        });
    };

    var handleStopProcess = function()
    {
        $('.stop-process').on('click',function(e)
        {
            e.preventDefault();
            
            var processesIds = [];
            var i = 0;
            
            $('#azure-processes .checkboxes').each(function()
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
            
            var button = $(this);
            var html = button.html();
  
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
                if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
                {
                    return false;
                }

                button.html("<i class='fa fa-spinner fa-spin'></i> Stopping ...");
                button.attr('disabled','disabled');
            
                var data = 
                { 
                    'controller' : 'Azure',
                    'action' : 'stopInstancesProcesses',
                    'parameters' : 
                    {
                        'processes-ids' : processesIds
                    }
                };

                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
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

                        button.html(html);
                        button.removeAttr('disabled');
                        iResponse.unblockUI();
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
        });
    };

    var handleAccountActions = function()
    {
        $('.start-azure-process').on('click',function(e)
        {
            e.preventDefault();
            var accountsIds = $('#azure-accounts').val();
            
            if(accountsIds == null || accountsIds == undefined || accountsIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one account !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var regions = $("#azure-regions").val();
            
            if(regions == null || regions == undefined || regions.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one region !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var processTimeValue = $("#azure-process-time-value").val();
            
            if(processTimeValue == null || processTimeValue == undefined || processTimeValue == '')
            {
                iResponse.alertBox({title: 'Please enter a process time value !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var processTimeUnit = $("#azure-process-time-unit").val();
            
            if(processTimeUnit == null || processTimeUnit == undefined || processTimeUnit == '')
            {
                iResponse.alertBox({title: 'Please select a process time unit !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var processType = $("#azure-process-type").val();
            
            if(processType == null || processType == undefined || processType == '')
            {
                iResponse.alertBox({title: 'Please select a process type !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var button = $(this);
            var html = button.html();
            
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
                if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
                {
                    return false;
                }
                
                button.html("<i class='fa fa-spinner fa-spin'></i> Executing ...");
                button.attr('disabled','disabled');

                var data = 
                { 
                    'controller' : 'Azure',
                    'action' : 'executeAccountActions', 
                    'parameters' : 
                    {   
                        'accounts-ids' : accountsIds,
                        'regions' : regions,
                        'process-time-value' : processTimeValue,
                        'process-time-unit' : processTimeUnit,
                        'process-type' : processType
                    }
                };

                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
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
                        iResponse.unblockUI();
                        
                        // refresh table 
                        $('.filter-submit').click();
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
        });
        
        $('#azure-processes').on('click','.show-process-regions',function(e)
        {
            e.preventDefault();
            var id = $(this).attr('data-id');

            iResponse.blockUI();
            
            var data = 
            { 
                'controller' : 'Azure',
                'action' : 'getProcessRegions',
                'parameters' : 
                {
                    'id' : id
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                success:function(result) 
                {
                    if(result != false)
                    {
                        var status = result['status'];

                        if(status == 200)
                        {
                            $("#process-regions .modal-title").html('Process Regions List');
                            $("#process-regions .process-regions-container").html(result['data']['regions']);
                            $("#process-regions").modal('toggle');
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
    
    var handleAccountStopProcess = function()
    {
        $('.stop-azure-process').on('click',function(e)
        {
            e.preventDefault();
            
            var processesIds = [];
            var i = 0;
            
            $('#azure-processes .checkboxes').each(function()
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
            
            var button = $(this);
            var html = button.html();
  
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
                if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
                {
                    return false;
                }

                button.html("<i class='fa fa-spinner fa-spin'></i> Stopping ...");
                button.attr('disabled','disabled');
            
                var data = 
                { 
                    'controller' : 'Azure',
                    'action' : 'stopAccountsProcesses',
                    'parameters' : 
                    {
                        'processes-ids' : processesIds
                    }
                };

                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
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

                        button.html(html);
                        button.removeAttr('disabled');
                        iResponse.unblockUI();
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
        });
    };
    
    var handleReactivateStopProcess = function()
    {
        $('.reactivate-azure-process').on('click',function(e)
        {
            e.preventDefault();
            
            var processesIds = [];
            var i = 0;
            
            $('#azure-processes .checkboxes').each(function()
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
            
            var button = $(this);
            var html = button.html();
  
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
                if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
                {
                    return false;
                }

                button.html("<i class='fa fa-spinner fa-spin'></i> Reactivating ...");
                button.attr('disabled','disabled');
            
                var data = 
                { 
                    'controller' : 'Azure',
                    'action' : 'reactivateAccountsProcesses',
                    'parameters' : 
                    {
                        'processes-ids' : processesIds
                    }
                };

                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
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

                        button.html(html);
                        button.removeAttr('disabled');
                        iResponse.unblockUI();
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
        });
    };
    
    var handleInstancesActions = function()
    {
        $('.azure-insatnces-change-ips').on('click',function(e)
        {
            e.preventDefault();
            var instancesIds = [];
            var i = 0;
            
            $('#azure-instances .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    instancesIds[i] = $(this).val();
                    i++;
                }
            });
            
            if(instancesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one process !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var button = $(this);
            var html = button.html();
            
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
                if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
                {
                    return false;
                }

                button.html("<i class='fa fa-spinner fa-spin'></i> Executing ...");
                button.attr('disabled','disabled');

                var data = 
                { 
                    'controller' : 'Azure',
                    'action' : 'executeInstancesChangeIps',
                    'parameters' : 
                    {
                        'instances-ids' : instancesIds
                    }
                };

                iResponse.blockUI();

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
                        iResponse.unblockUI();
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
        });
        
        $('.azure-insatnces-actions').on('click',function(e)
        {
            e.preventDefault();
            var action = $(this).attr("data-action");
            var instancesIds = [];
            var i = 0;
            
            $('#azure-instances .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    instancesIds[i] = $(this).val();
                    i++;
                }
            });
            
            if(instancesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one process !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var button = $(this);
            var html = button.html();
            
            swal({
                title: "Are you sure ?",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes",
                closeOnConfirm: true
            },
            function(isConfirmed)
            {
                if(isConfirmed)
                {
                    if(action == 'stop' || action == 'restart')
                    {
                        setTimeout(function()
                        {
                            swal({
                                title: "Do you want to change ips ?",
                                type: "warning",
                                showCancelButton: true,
                                confirmButtonClass: "btn-danger",
                                confirmButtonText: "Yes, change them !",
                                cancelButtonText: "No, keep them !",
                                closeOnConfirm: true,
                                closeOnCancel: true
                            },
                            function(isConfirmed)
                            {
                                if(isConfirmed)
                                {
                                    startInstanceAction(button,html,instancesIds,action,'yes');
                                }
                                else
                                {
                                    startInstanceAction(button,html,instancesIds,action,'no');
                                }
                            });
                        },500);
                    }
                    else
                    {
                        startInstanceAction(button,html,instancesIds,action,'no');
                    }
                }
            });
        });
    };

    var startInstanceAction = function(button,html,instancesIds,action,changeIps)
    {
        if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
        {
            return false;
        }

        button.html("<i class='fa fa-spinner fa-spin'></i> Executing ...");
        button.attr('disabled','disabled');

        var data = 
        { 
            'controller' : 'Azure',
            'action' : 'executeInstancesActions',
            'parameters' : 
            {
                'instances-ids' : instancesIds,
                'action' : action,
                'change-ips' : changeIps
            }
        };

        iResponse.blockUI();

        $.ajax({
            type: 'POST',
            url: iResponse.getBaseURL() + '/api.json',
            data : data,
            dataType : 'JSON',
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

                button.html(html);
                button.removeAttr('disabled');
                iResponse.unblockUI();
            },
            error: function (jqXHR, textStatus, errorThrown) 
            {
                iResponse.alertBox({title: textStatus + ' : ' + errorThrown, type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                button.html(html);
                button.removeAttr('disabled');
                iResponse.unblockUI();
            }
        });
    };
    
    var handleInstancesLogs = function()
    {
        $('.azure-logs-calculate').on('click',function(e)
        {
            e.preventDefault();
            var instancesIds = [];
            var i = 0;
            
            $('#azure-instances .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    instancesIds[i] = $(this).val();
                    i++;
                }
            });
            
            if(instancesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one process !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var button = $(this);
            var html = button.html();
            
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
                if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
                {
                    return false;
                }

                button.html("<i class='fa fa-spinner fa-spin'></i> Calculating ...");
                button.attr('disabled','disabled');
                
                var data = 
                { 
                    'controller' : 'Azure',
                    'action' : 'calculateInstancesLogs',
                    'parameters' : 
                    {
                        'instances-ids' : instancesIds
                    }
                };

                iResponse.blockUI();

                $.ajax({
                    type: 'POST',
                    url: iResponse.getBaseURL() + '/api.json',
                    data : data,
                    dataType : 'JSON',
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
                        iResponse.unblockUI();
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
        });
    };
    
    var handleChangeInstancesDomains = function()
    {
        $('.azure-domains-change').on('click',function(evt)
        {
            evt.preventDefault();

            var instancesIds = $('#instances').val();
            var domains = $("#domains").val();
            
            if(instancesIds == null || instancesIds == undefined || instancesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one instance !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            if(domains == null || domains == undefined || domains == '')
            {
                iResponse.alertBox({title: 'Please enter a domains list to update these instances !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var button = $(this);
            var html = button.html();

            if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
            {
                return false;
            }

            button.html("<i class='fa fa-spinner fa-spin'></i> Changing ...");
            button.attr('disabled','disabled');

            iResponse.blockUI();

            var data = 
            { 
                'controller' : 'Azure',
                'action' : 'changeInstancesDomains',
                'parameters' : 
                {
                    'instances-ids' : instancesIds,
                    'domains' : domains
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async : false,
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
                    iResponse.unblockUI();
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
    
    var handleCreateInstancesVmtas = function()
    {
        $('.azure-custom-vmtas-create').on('click',function(evt)
        {
            evt.preventDefault();

            var instancesIds = $('#instances').val();
            var multiplyRate = parseInt($("#multiply-rate").val());
            
            if(instancesIds == null || instancesIds == undefined || instancesIds.length == 0)
            {
                iResponse.alertBox({title: 'Please select at least one instance !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            if(multiplyRate == null || multiplyRate == undefined || multiplyRate == 0)
            {
                iResponse.alertBox({title: 'Please enter a multiply rate to update these instances !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            var button = $(this);
            var html = button.html();

            if(button.attr('disabled') == true || button.attr('disabled') == 'disabled')
            {
                return false;
            }

            button.html("<i class='fa fa-spinner fa-spin'></i> Creating ...");
            button.attr('disabled','disabled');

            iResponse.blockUI();

            var data = 
            { 
                'controller' : 'Azure',
                'action' : 'createInstancesVmtas',
                'parameters' : 
                {
                    'instances-ids' : instancesIds,
                    'multiply-rate' : multiplyRate
                }
            };

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                async : false,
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
                    iResponse.unblockUI();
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
    
    return {
        init: function() 
        {
            handleCreateInstances();
            handleStopProcess();
            handleInstancesActions();
            handleInstancesLogs();
            getAccountDomains();
            getRegionSizes();
            handleAccountActions();
            handleAccountStopProcess();
            handleChangeInstancesDomains();
            handleCreateInstancesVmtas();
            handleReactivateStopProcess();
        }
    };

}();

// initialize and activate the script
$(function(){ Azure.init(); }); 
