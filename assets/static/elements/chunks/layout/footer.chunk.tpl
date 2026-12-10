<footer class="site-footer">
    <div class="container site-footer__inner">
        <div class="site-footer__contacts">
            <p>{$_modx->config.contact_address}</p>
            <p>{$_modx->config.contact_schedule}</p>
            <p><a href="{$_modx->config.contact_phone_link}">{$_modx->config.contact_phone}</a></p>
        </div>
        <div class="site-footer__social">
            {if $_modx->config.social_telegram}
                <a href="{$_modx->config.social_telegram}" target="_blank" rel="noopener">Telegram</a>
            {/if}
            {if $_modx->config.social_whatsapp}
                <a href="{$_modx->config.social_whatsapp}" target="_blank" rel="noopener">WhatsApp</a>
            {/if}
            {if $_modx->config.social_vk}
                <a href="{$_modx->config.social_vk}" target="_blank" rel="noopener">ВКонтакте</a>
            {/if}
        </div>
        <div class="site-footer__legal">
            <p>{$_modx->config.footer_legal}</p>
            <p>&copy; {'!site_year' | snippet} {$_modx->config.brand_name}</p>
        </div>
    </div>
</footer>
{include 'scripts'}
</body>
</html>
