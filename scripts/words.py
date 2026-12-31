"""words.py: writes resources/lang and resources/activity. Order: en, ar, de, es, fr, ru, zh. Values stand as :name."""
import os
L = ['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh']
UI = {
'title': ('Bridge', 'Bridge', 'Bridge', 'Bridge', 'Bridge', 'Bridge', 'Bridge'),
'menu': ('Bridge', 'Bridge', 'Bridge', 'Bridge', 'Bridge', 'Bridge', 'Bridge'),
'description': ('Your shop and your panel as one.', 'متجرك ولوحتك كشيء واحد.', 'Dein Shop und dein Panel als eins.', 'Tu tienda y tu panel como uno solo.', 'Votre boutique et votre panel ne font qu’un.', 'Ваш магазин и ваша панель как одно целое.', '让您的商店和面板合为一体。'),
'again': ('Try again', 'حاول مجددًا', 'Noch einmal', 'Intentar de nuevo', 'Réessayer', 'Ещё раз', '重试'),
'cancel': ('Cancel', 'إلغاء', 'Abbrechen', 'Cancelar', 'Annuler', 'Отмена', '取消'),
'near': {
 'until': ('Paid until :date', 'مدفوع حتى :date', 'Bezahlt bis :date', 'Pagado hasta el :date', 'Payé jusqu’au :date', 'Оплачено до :date', '已付费至 :date'),
 'runs': ('Paid', 'مدفوع', 'Bezahlt', 'Pagado', 'Payé', 'Оплачено', '已付费'),
 'bill': ('A bill is waiting', 'هناك فاتورة بانتظارك', 'Eine Rechnung wartet', 'Hay una factura pendiente', 'Une facture est en attente', 'Есть неоплаченный счёт', '有一张待付账单'),
 'paused': ('Paused until it is paid', 'متوقف حتى يتم الدفع', 'Pausiert, bis bezahlt ist', 'En pausa hasta que se pague', 'En pause jusqu’au paiement', 'Приостановлен до оплаты', '已暂停，付款后恢复'),
 'ends': ('Will be deleted on :date', 'سيُحذف في :date', 'Wird am :date gelöscht', 'Se borrará el :date', 'Sera supprimé le :date', 'Будет удалён :date', '将于 :date 删除'),
 'pay': ('Pay', 'ادفع', 'Bezahlen', 'Pagar', 'Payer', 'Оплатить', '付款'),
 'other': ('Your server belongs to the account :email. You are signed in here with another one: sign out and come from the shop again.', 'خادمك يعود للحساب :email. أنت مسجّل هنا بحساب آخر: سجّل الخروج ثم تعال من المتجر مجددًا.', 'Dein Server gehört zum Konto :email. Du bist hier mit einem anderen angemeldet: Melde dich ab und komm noch einmal aus dem Shop.', 'Tu servidor es de la cuenta :email. Aquí has entrado con otra: cierra la sesión y vuelve desde la tienda.', 'Votre serveur appartient au compte :email. Vous êtes connecté ici avec un autre : déconnectez-vous et revenez depuis la boutique.', 'Ваш сервер принадлежит аккаунту :email. Здесь вы вошли под другим: выйдите и перейдите из магазина ещё раз.', '您的服务器属于账户 :email。您在此登录的是另一个账户：请退出后再从商店进入。'),
 'shop': ('Open in the shop', 'افتح في المتجر', 'Im Shop öffnen', 'Abrir en la tienda', 'Ouvrir dans la boutique', 'Открыть в магазине', '在商店中打开'),
},
'join': {
 'title': ('Connect with :shop?', 'هل تريد الربط مع :shop؟', 'Mit :shop verbinden?', '¿Conectar con :shop?', 'Relier à :shop ?', 'Связать с «:shop»?', '要与 :shop 关联吗？'),
 'the_shop': ('the shop', 'المتجر', 'dem Shop', 'la tienda', 'la boutique', 'магазин', '商店'),
 'who': ('The account :called in the shop and your account :me here. From then on you sign in once for both.', 'حساب :called في المتجر وحسابك :me هنا. بعدها تسجّل الدخول مرة واحدة للاثنين.', 'Das Konto :called im Shop und dein Konto :me hier. Danach meldest du dich nur einmal für beide an.', 'La cuenta :called de la tienda y tu cuenta :me de aquí. Después entras una sola vez en las dos.', 'Le compte :called de la boutique et votre compte :me ici. Ensuite, une seule connexion suffit pour les deux.', 'Аккаунт :called в магазине и ваш аккаунт :me здесь. После этого для обоих хватит одного входа.', '商店账户 :called 与您在此处的账户 :me。之后登录一次即可使用两者。'),
 'only': ('Only say yes if you came here from the shop yourself and that account is yours.', 'وافق فقط إذا أتيت إلى هنا من المتجر بنفسك وكان ذلك الحساب لك.', 'Sage nur ja, wenn du selbst vom Shop hierher gekommen bist und das Konto dir gehört.', 'Di que sí solo si has venido tú desde la tienda y esa cuenta es tuya.', 'N’acceptez que si vous venez vous-même de la boutique et que ce compte est le vôtre.', 'Соглашайтесь, только если вы сами пришли из магазина и тот аккаунт ваш.', '仅当您自己从商店来到这里且该账户属于您时才同意。'),
 'yes': ('Connect', 'اربط', 'Verbinden', 'Conectar', 'Relier', 'Связать', '关联'),
 'no': ('Not now', 'ليس الآن', 'Jetzt nicht', 'Ahora no', 'Pas maintenant', 'Не сейчас', '暂不'),
},
'admin': {
 'shop': ('Your shop', 'متجرك', 'Dein Shop', 'Tu tienda', 'Votre boutique', 'Ваш магазин', '您的商店'),
 'none': ('No shop is connected. Make a code here and put it into Paymenter under Servers, Bridge.', 'لا متجر مرتبط. أنشئ رمزًا هنا وضعه في Paymenter ضمن Servers ثم Bridge.', 'Kein Shop ist verbunden. Erstelle hier einen Code und trage ihn in Paymenter unter Servers, Bridge ein.', 'No hay ninguna tienda conectada. Crea aquí un código y ponlo en Paymenter, en Servers, Bridge.', 'Aucune boutique n’est reliée. Créez un code ici et saisissez-le dans Paymenter, sous Servers, Bridge.', 'Магазин не подключён. Создайте здесь код и введите его в Paymenter: Servers, Bridge.', '尚未连接商店。在此生成代码，然后填入 Paymenter 的 Servers、Bridge。'),
 'waits': ('The code is made. As soon as the shop has it, it shows up here.', 'الرمز جاهز. سيظهر المتجر هنا حالما تضعه فيه.', 'Der Code ist erstellt. Sobald der Shop ihn hat, erscheint er hier.', 'El código está listo. En cuanto la tienda lo tenga, aparecerá aquí.', 'Le code est prêt. Dès que la boutique l’a reçu, elle apparaît ici.', 'Код создан. Как только он будет в магазине, магазин появится здесь.', '代码已生成。商店填入后会显示在这里。'),
 'seen': ('Last heard on :date.', 'آخر تواصل في :date.', 'Zuletzt gehört am :date.', 'Última señal el :date.', 'Dernier signe le :date.', 'Последняя связь :date.', '上次联系：:date。'),
 'people': ('Connected accounts: :count', 'الحسابات المرتبطة: :count', 'Verbundene Konten: :count', 'Cuentas conectadas: :count', 'Comptes reliés : :count', 'Связанных аккаунтов: :count', '已关联账户：:count'),
 'start': ('Make a code', 'أنشئ رمزًا', 'Code erstellen', 'Crear código', 'Créer un code', 'Создать код', '生成代码'),
 'show': ('Show the code', 'أظهر الرمز', 'Code zeigen', 'Mostrar el código', 'Afficher le code', 'Показать код', '显示代码'),
 'code': ('Code for the shop', 'الرمز للمتجر', 'Code für den Shop', 'Código para la tienda', 'Code pour la boutique', 'Код для магазина', '商店代码'),
 'code_help': ('Whoever has it can make and delete the servers of the shop. Give it only to your own shop.', 'من يملكه يستطيع إنشاء خوادم المتجر وحذفها. لا تعطه إلا لمتجرك.', 'Wer ihn hat, kann die Server des Shops erstellen und löschen. Gib ihn nur deinem eigenen Shop.', 'Quien lo tenga puede crear y borrar los servidores de la tienda. Dáselo solo a tu propia tienda.', 'Celui qui l’a peut créer et supprimer les serveurs de la boutique. Ne le donnez qu’à votre propre boutique.', 'У кого он есть, тот может создавать и удалять серверы магазина. Давайте его только своему магазину.', '持有者可以创建和删除商店的服务器。只提供给您自己的商店。'),
 'copy': ('Copy', 'انسخ', 'Kopieren', 'Copiar', 'Copier', 'Копировать', '复制'),
 'copied': ('Copied', 'تم النسخ', 'Kopiert', 'Copiado', 'Copié', 'Скопировано', '已复制'),
 'copy_self': ('Select the code and copy it yourself.', 'حدّد الرمز وانسخه بنفسك.', 'Markiere den Code und kopiere ihn selbst.', 'Selecciona el código y cópialo tú.', 'Sélectionnez le code et copiez-le vous-même.', 'Выделите код и скопируйте его сами.', '请选中代码并手动复制。'),
 'test': ('Test', 'اختبر', 'Testen', 'Probar', 'Tester', 'Проверить', '测试'),
 'good': ('The shop answers.', 'المتجر يجيب.', 'Der Shop antwortet.', 'La tienda responde.', 'La boutique répond.', 'Магазин отвечает.', '商店有响应。'),
 'silent': ('The shop does not answer. Can this panel reach its address?', 'المتجر لا يجيب. هل تستطيع هذه اللوحة الوصول إلى عنوانه؟', 'Der Shop antwortet nicht. Erreicht dieses Panel seine Adresse?', 'La tienda no responde. ¿Puede este panel llegar a su dirección?', 'La boutique ne répond pas. Ce panel peut-il joindre son adresse ?', 'Магазин не отвечает. Доступен ли его адрес с этой панели?', '商店没有响应。此面板能访问它的地址吗？'),
 'new': ('New code', 'رمز جديد', 'Neuer Code', 'Código nuevo', 'Nouveau code', 'Новый код', '新代码'),
 'ask_new': ('The old code stops at once. Until the new one is in the shop, it can make no servers. Nothing is deleted.', 'يتوقف الرمز القديم فورًا. لن يستطيع المتجر إنشاء خوادم حتى تضع الرمز الجديد فيه. لا يُحذف شيء.', 'Der alte Code gilt sofort nicht mehr. Bis der neue im Shop ist, kann dieser keine Server erstellen. Nichts wird gelöscht.', 'El código anterior deja de valer al momento. Hasta que el nuevo esté en la tienda, esta no puede crear servidores. No se borra nada.', 'L’ancien code cesse de fonctionner aussitôt. Tant que le nouveau n’est pas dans la boutique, elle ne peut pas créer de serveurs. Rien n’est supprimé.', 'Старый код сразу перестанет действовать. Пока новый не введён в магазине, он не сможет создавать серверы. Ничего не удаляется.', '旧代码立即失效。在商店填入新代码之前，无法创建服务器。不会删除任何内容。'),
 'end': ('Disconnect', 'افصل', 'Trennen', 'Desconectar', 'Déconnecter', 'Отключить', '断开连接'),
 'ask_end': ('The shop can then do nothing here any more. All servers stay as they are.', 'لن يستطيع المتجر بعدها فعل أي شيء هنا. تبقى كل الخوادم كما هي.', 'Der Shop kann hier dann nichts mehr tun. Alle Server bleiben, wie sie sind.', 'La tienda ya no podrá hacer nada aquí. Todos los servidores quedan como están.', 'La boutique ne pourra plus rien faire ici. Tous les serveurs restent tels quels.', 'После этого магазин ничего не сможет здесь делать. Все серверы останутся как есть.', '之后商店将无法在此执行任何操作。所有服务器保持不变。'),
 'servers': ('Servers of the shop', 'خوادم المتجر', 'Server des Shops', 'Servidores de la tienda', 'Serveurs de la boutique', 'Серверы магазина', '商店的服务器'),
 'service': ('Service :number', 'الخدمة :number', 'Dienst :number', 'Servicio :number', 'Service :number', 'Услуга :number', '服务 :number'),
 'is_ready': ('Paid', 'مدفوع', 'Bezahlt', 'Pagado', 'Payé', 'Оплачен', '已付费'),
 'is_paused': ('Not paid, paused', 'غير مدفوع، متوقف', 'Nicht bezahlt, pausiert', 'Sin pagar, en pausa', 'Impayé, en pause', 'Не оплачен, приостановлен', '未付费，已暂停'),
 'is_gone': ('Server deleted', 'الخادم محذوف', 'Server gelöscht', 'Servidor borrado', 'Serveur supprimé', 'Сервер удалён', '服务器已删除'),
 'is_moved': ('Belongs to somebody else', 'يعود لشخص آخر', 'Gehört jemand anderem', 'Es de otra persona', 'Appartient à quelqu’un d’autre', 'Принадлежит другому', '属于其他人'),
 'ends': ('Will be deleted on :date', 'سيُحذف في :date', 'Wird am :date gelöscht', 'Se borrará el :date', 'Sera supprimé le :date', 'Будет удалён :date', '将于 :date 删除'),
}}
AC = {'server': {'bridge': {
 'start': ('Started the server from the shop', 'شغّل الخادم من المتجر', 'Hat den Server aus dem Shop gestartet', 'Inició el servidor desde la tienda', 'A démarré le serveur depuis la boutique', 'Запустил сервер из магазина', '从商店启动了服务器'),
 'stop': ('Stopped the server from the shop', 'أوقف الخادم من المتجر', 'Hat den Server aus dem Shop gestoppt', 'Detuvo el servidor desde la tienda', 'A arrêté le serveur depuis la boutique', 'Остановил сервер из магазина', '从商店停止了服务器'),
 'restart': ('Restarted the server from the shop', 'أعاد تشغيل الخادم من المتجر', 'Hat den Server aus dem Shop neu gestartet', 'Reinició el servidor desde la tienda', 'A redémarré le serveur depuis la boutique', 'Перезапустил сервер из магазина', '从商店重启了服务器'),
 'kill': ('Forced the server off from the shop', 'أطفأ الخادم قسرًا من المتجر', 'Hat den Server aus dem Shop hart beendet', 'Forzó la parada desde la tienda', 'A forcé l’arrêt depuis la boutique', 'Принудительно выключил сервер из магазина', '从商店强制关闭了服务器'),
 'command': ('Sent ":command" from the shop', 'أرسل ":command" من المتجر', 'Hat ":command" aus dem Shop gesendet', 'Envió ":command" desde la tienda', 'A envoyé ":command" depuis la boutique', 'Отправил ":command" из магазина', '从商店发送了 ":command"'),
}}, 'user': {'bridge': {
 'connect': ('Connected this account with the shop', 'ربط هذا الحساب بالمتجر', 'Hat dieses Konto mit dem Shop verbunden', 'Conectó esta cuenta con la tienda', 'A relié ce compte à la boutique', 'Связал этот аккаунт с магазином', '将此账户与商店关联'),
 'part': ('Separated this account from the shop', 'فصل هذا الحساب عن المتجر', 'Hat dieses Konto vom Shop getrennt', 'Separó esta cuenta de la tienda', 'A séparé ce compte de la boutique', 'Отвязал этот аккаунт от магазина', '取消了此账户与商店的关联'),
}}, 'auth': {'bridge': {'in': ('Came in from the shop', 'دخل من المتجر', 'Kam aus dem Shop herein', 'Entró desde la tienda', 'Est entré depuis la boutique', 'Вошёл из магазина', '从商店登录')}},
'admin': {'bridge': {
 'code': ('Made a new code for the shop', 'أنشأ رمزًا جديدًا للمتجر', 'Hat einen neuen Code für den Shop erstellt', 'Creó un código nuevo para la tienda', 'A créé un nouveau code pour la boutique', 'Создал новый код для магазина', '为商店生成了新代码'),
 'drop': ('Disconnected the shop', 'فصل المتجر', 'Hat den Shop getrennt', 'Desconectó la tienda', 'A déconnecté la boutique', 'Отключил магазин', '断开了商店'),
}}}
def php(d, at, deep=1):
    out = ''
    for k, v in d.items():
        pad = '    ' * deep
        if isinstance(v, dict): out += f"{pad}'{k}' => [\n{php(v, at, deep + 1)}{pad}],\n"
        else: assert len(v) == 7 and "'" not in v[at], (k, v[at]); out += f"{pad}'{k}' => '{v[at]}',\n"
    return out
for at, l in enumerate(L):
    for f in ([l, 'zh-Hans'] if l == 'zh' else [l]):
        for kind, words, name in (('lang', UI, 'ui'), ('activity', AC, 'activity')):
            os.makedirs(f'resources/{kind}/{f}', exist_ok=True)
            open(f'resources/{kind}/{f}/{name}.php', 'w', encoding='utf8', newline='\n').write('<?php\n\nreturn [\n' + php(words, at) + '];\n')
print('ok')
