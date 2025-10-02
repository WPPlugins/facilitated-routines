jQuery(function($){
    function runner(cfg){
        let running=false, total=0, processed=0, page=1, batch=25, renamed=0, skipped=0, errors=0, found=0, deleted=0;
        function bar($bar,$stats){
            const pct = total>0 ? Math.min(100, Math.round((processed/total)*100)) : 0;
            $bar.attr({'role':'progressbar','aria-valuemin':0,'aria-valuemax':100,'aria-valuenow':pct});$bar.css({width: pct+'%'});
            $stats.text('Processados: '+processed+' de '+total+' | Renomeados: '+renamed+' | Ignorados: '+skipped+' | Erros: '+errors+' | Apagados: '+deleted+' | Encontrados: '+found);
        }
        function finish($btn,$stats){ running=false; $btn.prop('disabled',false); if(processed>=total){ $stats.append(' ✔️ concluído'); } }
        function process($btn,$bar,$stats,$list){
            $.post(FACIROI18N.ajaxUrl, { action: cfg.process, _ajax_nonce: cfg.nonceProcess, page: page, batch: batch })
            .done(function(resp){
                if(!resp || !resp.success){ finish($btn,$stats); return; }
                const d = resp.data || {};
                processed += d.processed||0; renamed+=d.renamed||0; skipped+=d.skipped||0; errors+=d.errors||0; deleted+=d.deleted||0; found+=d.found||0;
                if(d.items && $list){ if(d.items.length && $list.is(':hidden')){ $list.prev('h3').show(); $list.show(); } d.items.forEach(function(it){ $list.append(it); }); }
                bar($bar,$stats);
                if(d.done || processed>=total){ finish($btn,$stats); return; }
                page++; setTimeout(function(){ process($btn,$bar,$stats,$list); }, 120);
            }).fail(function(){ finish($btn,$stats); });
        }
        this.start = function($btn,$barWrap,$bar,$stats,$list){
            if(running){ return; }
            running=true; $btn.prop('disabled',true); $barWrap.show(); $bar.css({width:'0%'}); $stats.text('Preparando...');
            $.post(FACIROI18N.ajaxUrl, { action: cfg.prepare, _ajax_nonce: cfg.noncePrepare })
            .done(function(resp){
                if(!resp || !resp.success){ finish($btn,$stats); return; }
                const d = resp.data || {}; total = d.total||0; batch = d.batch||batch; processed=renamed=skipped=errors=found=deleted=0; page=1;
                bar($bar,$stats);
                if(total===0){ finish($btn,$stats); return; }
                process($btn,$bar,$stats,$list);
            }).fail(function(){ finish($btn,$stats); });
        };
    }
    $('.nav-tab').on('click', function(e){
        e.preventDefault();
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        const tab = $(this).data('fr-tab');
        $('.fr-panel').hide();
        $('.fr-panel-'+tab).show();
    });
    const r1 = new runner({ prepare:'faciro_settings_prepare_bulk', process:'faciro_settings_process_bulk', noncePrepare:FACIROI18N.noncePrepare, nonceProcess:FACIROI18N.nonceProcess });
    $('#fr-run').on('click', function(e){ e.preventDefault(); r1.start($(this), $('#fr-progress'), $('#fr-bar'), $('#fr-stats')); });
    const r2 = new runner({ prepare:'faciro_settings_prepare_clean', process:'faciro_settings_process_clean', noncePrepare:FACIROI18N.noncePrepareClean, nonceProcess:FACIROI18N.nonceProcessClean });
    $('#fr-clean-run').on('click', function(e){ e.preventDefault(); r2.start($(this), $('#fr-clean-progress'), $('#fr-clean-bar'), $('#fr-clean-stats')); });
    const r3 = new runner({ prepare:'faciro_settings_prepare_find', process:'faciro_settings_process_find', noncePrepare:FACIROI18N.noncePrepareFind, nonceProcess:FACIROI18N.nonceProcessFind });
    $('#fr-find-run').on('click', function(e){ e.preventDefault(); r3.start($(this), $('#fr-find-progress'), $('#fr-find-bar'), $('#fr-find-stats'), $('#fr-find-list')); });
    const r4 = new runner({ prepare:'faciro_settings_prepare_broken', process:'faciro_settings_process_broken', noncePrepare:FACIROI18N.noncePrepareBroken, nonceProcess:FACIROI18N.nonceProcessBroken });
    $('#fr-broken-run').on('click', function(e){ e.preventDefault(); r4.start($(this), $('#fr-broken-progress'), $('#fr-broken-bar'), $('#fr-broken-stats'), $('#fr-broken-list')); });
    const r5 = new runner({ prepare:'faciro_settings_prepare_broken_fix_all', process:'faciro_settings_process_broken_fix_all', noncePrepare:FACIROI18N.noncePrepareBfixAll, nonceProcess:FACIROI18N.nonceProcessBfixAll });
    $('#fr-bfix-run').on('click', function(e){ e.preventDefault(); r5.start($(this), $('#fr-bfix-progress'), $('#fr-bfix-bar'), $('#fr-bfix-stats')); });
    $('#fr-broken-list').on('click','.fr-fix-post', function(e){
        e.preventDefault();
        const $btn = $(this), postId = $btn.data('post');
        $btn.prop('disabled', true);
        $.post(FACIROI18N.ajaxUrl, { action:'faciro_settings_fix_broken_post', _ajax_nonce: FACIROI18N.nonceFixBroken, post_id: postId })
        .done(function(resp){ if(resp && resp.success){ $btn.after('<span> ✔️</span>'); } else { $btn.after('<span> ⚠️</span>'); } })
        .fail(function(){ $btn.after('<span> ⚠️</span>'); });
    });
});