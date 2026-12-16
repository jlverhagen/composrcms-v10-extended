import io,tarfile
for name,variant in [('installer','custom'),('recommend','custom'),('failover','custom'),('tickets','custom'),('supermember_directory','custom'),('supermember_directory','extra'),('supermember_directory','name'),('supermember_directory','short')]:
    with tarfile.open('originals/'+name+'.tar') as src, tarfile.open('control-'+variant+'-'+name+'.tar','w',format=tarfile.USTAR_FORMAT) as dst:
        for m in src:
            if variant=='short' and m.name=='lang/EN/supermembers.ini':continue
            data=src.extractfile(m).read()
            if variant=='custom' and m.name in ['themes/default/templates/INSTALLER_STEP_2.tpl','pages/modules/recommend.php','data/failover_script.php','sources/tickets.php','lang/EN/supermembers.ini']:data+=b'local override'
            if variant=='name' and m.name=='addon.inf':data=b'name="unrelated"\n'
            m.size=len(data)
            dst.addfile(m,io.BytesIO(data))
        if variant=='extra':
            dst.addfile(tarfile.TarInfo('text_custom/local.ini'))
