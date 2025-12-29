var Gsuite = function() 
{	
	var handleAddUsersGsuite = function()
    {
        $('.add-users-to-gsuite').on('click',function(e)
        {
            e.preventDefault();
 
            $('#gsuite-account .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    var win = window.open(iResponse.getBaseURL() + '/gsuite/users/add/' + $(this).val() + '.html', 'gapi_' + $(this).val());
                    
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
		
		$('.add-users-to-gsuite-api').on('click',function(e)
        {
            e.preventDefault();
 
            $('#gsuite-account .checkboxes').each(function()
            {
                if($(this).is(":checked"))
                {
                    var win = window.open(iResponse.getBaseURL() + '/gsuite/add-users-api/' + $(this).val() + '.html', 'gapi_' + $(this).val());
                    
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

        $('.create-gsuite-users').on('click',function(evt)
        {
            evt.preventDefault();

            var accountId = $('#account-id').val();
            var accountName = $('#account-name').val();
            var domains = $('#domains').val();
            var nbUsers = parseInt($("#nb-users").val());
            var adminUsers = $("#admin-users").val();
            
            if(accountId == null || accountId == undefined || accountId == 0)
            {
                iResponse.alertBox({title: 'Please select an account !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
            
            if(nbUsers == null || nbUsers == undefined || nbUsers == 0)
            {
                iResponse.alertBox({title: 'Please enter a number of users to create !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }

            if(accountName == null || accountName == undefined)
            {
                iResponse.alertBox({title: 'Account Name not found !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
			
			if(domains == null || domains == undefined)
            {
                iResponse.alertBox({title: 'Select Domain names!', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
                return false;
            }
			
			if(adminUsers == null || adminUsers == undefined)
            {
                iResponse.alertBox({title: 'Enter Admin of Users !', type: "error", allowOutsideClick: "true", confirmButtonClass: "btn-danger"});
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
				'controller' : 'GsuiteApi',
				'action' : 'createUsers',
				'parameters' : 
				{
					'account-id' : accountId,
					'account-name' : accountName,
					'domains' : domains,
                    'nb-of-users' : nbUsers,
                    'admin-users' : adminUsers
				}
			};

            $.ajax({
                type: 'POST',
                url: iResponse.getBaseURL() + '/api.json',
                data : data,
                dataType : 'JSON',
                success:function(result) 
                {
                    console.log(result);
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
                    //$('.filter-submit').click();
                        
                    button.html(html);
                    button.removeAttr('disabled');
                    iResponse.unblockUI();
                },
                error: function (jqXHR, textStatus, errorThrown) 
                {
					//console.log(jqXHR);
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
            handleAddUsersGsuite();
            //handleSaveGsuiteAccount();
        }
    };
	
}();

// initialize and activate the script
$(function(){ Gsuite.init(); });