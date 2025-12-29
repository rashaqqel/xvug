<virtual-mta $p_vmta>
    smtp-source-host $p_ip $p_domain
    <domain *>
        route $p_route
    </domain>
</virtual-mta>