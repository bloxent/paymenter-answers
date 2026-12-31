# Writes lang/<l>/t.php of Answers out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'menu': ('Ask', 'اسأل', 'Fragen', 'Preguntar', 'Demander', 'Спросить', '提问'),
'title': ('What would you like to know?', 'ماذا تريد أن تعرف؟', 'Was möchtest du wissen?', '¿Qué quieres saber?', 'Que veux-tu savoir ?', 'Что вы хотите узнать?', '您想了解什么？'),
'question': ('Your question', 'سؤالك', 'Deine Frage', 'Tu pregunta', 'Ta question', 'Ваш вопрос', '您的问题'),
'ask': ('Ask', 'اسأل', 'Fragen', 'Preguntar', 'Demander', 'Спросить', '提问'),
'looking': ('Looking through our pages', 'جارٍ البحث في صفحاتنا', 'Wir sehen auf unseren Seiten nach', 'Buscando en nuestras páginas', 'Recherche dans nos pages', 'Ищем на наших страницах', '正在查找我们的页面'),
'outside': ('A program writes the answer from our pages, and for that your question goes to an outside service. Write no passwords or private things.', 'يكتب برنامج الجواب اعتماداً على صفحاتنا، ولذلك يُرسل سؤالك إلى خدمة خارجية. لا تكتب كلمات مرور أو أموراً خاصة.', 'Ein Programm schreibt die Antwort aus unseren Seiten, dafür geht deine Frage an einen Dienst außerhalb. Schreib keine Passwörter oder private Dinge.', 'Un programa escribe la respuesta a partir de nuestras páginas y para ello envía tu pregunta a un servicio externo. No escribas contraseñas ni datos privados.', 'Un programme écrit la réponse à partir de nos pages et envoie pour cela ta question à un service externe. N’écris ni mot de passe ni donnée privée.', 'Ответ пишет программа по нашим страницам, для этого вопрос передаётся внешней службе. Не пишите пароли и личные данные.', '程序会根据我们的页面撰写回答，因此您的问题会发送给外部服务。请勿填写密码或私人信息。'),
'often': ('Often asked', 'أسئلة متكررة', 'Oft gefragt', 'Preguntas habituales', 'Souvent demandé', 'Часто спрашивают', '常见问题'),
'nothing': ('Our pages do not say anything about this. Ask us directly, we answer you.', 'لا يوجد شيء عن هذا في صفحاتنا. اسألنا مباشرة وسنجيبك.', 'Dazu steht nichts auf unseren Seiten. Frag uns direkt, wir antworten dir.', 'Nuestras páginas no dicen nada sobre esto. Pregúntanos directamente y te respondemos.', 'Nos pages ne disent rien à ce sujet. Demande-nous directement, nous te répondrons.', 'На наших страницах об этом ничего нет. Спросите нас напрямую, мы ответим.', '我们的页面没有相关内容。请直接联系我们，我们会回复您。'),
'helped': ('Did this help?', 'هل أفادك هذا؟', 'Hat das geholfen?', '¿Te ha ayudado?', 'Cela t’a aidé ?', 'Это помогло?', '有帮助吗？'),
'yes': ('Yes', 'نعم', 'Ja', 'Sí', 'Oui', 'Да', '有'),
'no': ('No', 'لا', 'Nein', 'No', 'Non', 'Нет', '没有'),
'thanks': ('Thank you.', 'شكراً لك.', 'Danke.', 'Gracias.', 'Merci.', 'Спасибо.', '谢谢。'),
'person': ('Ask a person', 'اسأل شخصاً من الفريق', 'Einen Menschen fragen', 'Preguntar a una persona', 'Demander à une personne', 'Спросить человека', '联系人工'),
'near': ('Perhaps this already helps', 'ربما يفيدك هذا', 'Vielleicht hilft das schon', 'Quizá esto ya te ayude', 'Cela aide peut-être déjà', 'Возможно, это уже поможет', '也许这些已经能帮到您'),
'all_help': ('All help pages', 'كل صفحات المساعدة', 'Alle Hilfeseiten', 'Todas las páginas de ayuda', 'Toutes les pages d’aide', 'Все страницы помощи', '所有帮助页面'),
'price': ('Price from', 'السعر من', 'Preis ab', 'Precio desde', 'Prix à partir de', 'Цена от', '起价'),
'slow': ('Those were many questions. Go on in a while, or write us a ticket.', 'هذه أسئلة كثيرة. تابع بعد قليل أو افتح تذكرة.', 'Das waren viele Fragen. Mach in einer Weile weiter oder schreib uns ein Ticket.', 'Han sido muchas preguntas. Sigue en un rato o escríbenos un ticket.', 'Cela fait beaucoup de questions. Continue dans un moment ou écris-nous un ticket.', 'Слишком много вопросов. Продолжите чуть позже или напишите тикет.', '提问太多了。请稍后再继续，或提交工单。'),
'length': ('Write a question with 3 to 600 letters.', 'اكتب سؤالاً من 3 إلى 600 حرف.', 'Schreib eine Frage mit 3 bis 600 Zeichen.', 'Escribe una pregunta de 3 a 600 letras.', 'Écris une question de 3 à 600 lettres.', 'Напишите вопрос от 3 до 600 букв.', '请输入 3 到 600 个字的问题。'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentAnswers/lang/'
for at, l in enumerate(L):
    os.makedirs(here + l, exist_ok=True)
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/t.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
