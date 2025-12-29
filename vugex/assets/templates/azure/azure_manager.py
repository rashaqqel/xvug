#
# @app iResponse Application
# @author iResponse Dev Team
# @date 2020
# @name azure_manager.py
# @description azure manager
#
import os
import sys
import time
import string
import random
from azure.identity import ClientSecretCredential
from azure.mgmt.compute import ComputeManagementClient
from azure.mgmt.network import NetworkManagementClient

# generate random string
def get_random_string(size = 6, chars = string.ascii_lowercase + string.digits):
    return ''.join(random.choice(chars) for _ in range(size))

# check for parameters lenght
if len(sys.argv) != 4 :
    sys.exit('please provide an action and pmta behaviour and a delay time!')
    
action = sys.argv[1]
pmta_action = sys.argv[2]
delay_time = int(sys.argv[3])

# check if delay time is a positive number
if action != 'change-ips' and action != 'change-ips-rdns' :
    sys.exit('unsupported operation !')

# check if delay time is a positive number
if delay_time <= 0 :
    sys.exit('delay time should be greater than 0 !')
    
# print message
print('connecting to azure account ....')

# account credentials
client_id = '$p_client_id'
tenant_id = '$p_tenent_id'
client_secret = '$p_client_secret'
subscription_id = '$p_subscription_id'
instance_name='$p_instance_id'
client_credentials = ClientSecretCredential(client_secret=client_secret,client_id=client_id,tenant_id=tenant_id)
compute_client = ComputeManagementClient(credential=client_credentials,subscription_id=subscription_id)
network_client = NetworkManagementClient(credential=client_credentials,subscription_id=subscription_id)

# print message
print('connection to azure account succeeded !')

# print message
print('retreiving virtual machine ' + instance_name + ' ..')

# get virtual machine
virtual_machine = compute_client.virtual_machines.get(instance_name + '_res_gr',instance_name,expand='instanceView')

# start process
while True:
    
    if pmta_action == 'pause-resume' :
        print('pausing all queues in power mta ..')
        os.system("pmta pause queue */*")
    
    # loop through all nics
    for network_interface in virtual_machine.network_profile.network_interfaces:
        try :
            network_interface_name = network_interface.id.rsplit('/', 1)[-1]

            # print message
            print('retreiving network interface ' + network_interface_name + ' ..')

            # get network interface object
            network_interface = network_client.network_interfaces.get(instance_name + '_res_gr',network_interface_name)

            # loop through all ip configurations and disassociate ips
            for ip_configuration in network_interface.ip_configurations:
                if ip_configuration.primary != True:
                    ip_configuration.public_ip_address = None

            # print message
            print('disassociating ips from network interface ' + network_interface_name + ' ..')
            
            # update network interface
            network_client.network_interfaces.begin_create_or_update(instance_name + '_res_gr',network_interface.name,network_interface).result()

            # loop through all ip configurations and associate ips
            for ip_configuration in network_interface.ip_configurations:
                if ip_configuration.primary != True:
                    pip = network_client.public_ip_addresses.get(instance_name + '_res_gr',ip_configuration.name.replace("_ipconf_", "_pip_"))

                    if action == 'change-ips-rdns' :

                        # change rdns
                        sub = get_random_string(5,string.ascii_lowercase) + get_random_string(3,string.digits);
                        pip.dns_settings.domain_name_label = sub
                        pip.dns_settings.fqdn = sub + '.' + network_interface.location + '.cloudapp.azure.com'
                        pip.dns_settings.reverse_fqdn = sub + '.' + network_interface.location + '.cloudapp.azure.com'
                        
                        # print message
                        print('updating rdns for ip ' + ip_configuration.name.replace("_ipconf_", "_pip_") + ' ..')
                        
                        # update public ip address
                        network_client.public_ip_addresses.begin_create_or_update(instance_name + '_res_gr',pip.name,pip).result()

                    ip_configuration.public_ip_address = pip

            # print message
            print('associating ips from network interface ' + network_interface_name + ' ..')

            # update network interface
            network_client.network_interfaces.begin_create_or_update(instance_name + '_res_gr',network_interface.name,network_interface).result()
        except :
            print('error occured trying to change ips for nic :  ' + network_interface_name + ' !')
    
    if pmta_action == 'pause-resume' :
        print('resuming all queues in power mta ..')
        os.system("pmta resume queue */*")
    elif pmta_action == 'schedule' :
        print('scheduling all queues in power mta ..')
        os.system("pmta schedule */*")
    elif pmta_action == 'restart' :
        print('restarting power mta ..')
        os.system("service pmta restart")
    
    # sleep for a delay period
    time.sleep(delay_time)