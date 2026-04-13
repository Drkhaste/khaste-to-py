import os
import django

os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'med_project.settings')
django.setup()

from django.contrib.auth.models import User
from courses.models import Course, Lesson, Topic, SectionType, TopicSection, Flashcard, Test
from leitner.models import LeitnerBox
from mindmaps.models import MindMap

def populate():
    # User
    if not User.objects.filter(username='admin').exists():
        User.objects.create_superuser('admin', 'admin@example.com', 'admin')

    # Section Type
    st, _ = SectionType.objects.get_or_create(title='درسنامه', icon_class='fa-book', is_starred=True)

    # Course
    course, _ = Course.objects.get_or_create(title='دوره مقدماتی پزشکی', slug='med-intro')

    # Lesson
    lesson, _ = Lesson.objects.get_or_create(course=course, title='درس اول: آناتومی', slug='anatomy', order=1)

    # Topic
    topic, _ = Topic.objects.get_or_create(lesson=lesson, title='استخوان‌شناسی', slug='osteology', order=1)

    # Section
    TopicSection.objects.get_or_create(topic=topic, section_type=st, content='<p>محتوای آموزشی درباره استخوان‌ها...</p>', order=1)

    # Flashcard
    Flashcard.objects.get_or_create(topic=topic, question='تعداد استخوان‌های بدن؟', answer='۲۰۶ عدد')

    # Test
    Test.objects.get_or_create(
        topic=topic,
        identifier='Q1',
        question='کدام استخوان بزرگترین است؟',
        option1='جمجمه',
        option2='ران (فمور)',
        option3='بازو',
        option4='لگن',
        correct_option=2,
        explanation='استخوان فمور بزرگترین استخوان بدن است.'
    )

    # Leitner
    box, _ = LeitnerBox.objects.get_or_create(title='آناتومی پایه')
    box.flashcards.set(Flashcard.objects.all())

    # MindMap
    MindMap.objects.get_or_create(
        title='نقشه ذهنی آناتومی',
        data='آناتومی\n  بالاتنه\n    سر\n    گردن\n  پایین‌تنه',
        layout='both'
    )

if __name__ == '__main__':
    populate()
    print("Data populated successfully.")
