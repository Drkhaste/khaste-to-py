from django.test import TestCase, Client
from django.urls import reverse
from django.contrib.auth.models import User
from courses.models import Course, Lesson, Topic, Flashcard
from leitner.models import LeitnerBox, UserProgress

class LeitnerTestCase(TestCase):
    def setUp(self):
        self.user = User.objects.create_user(username='testuser', password='password')
        self.course = Course.objects.create(title='Course 1', slug='course-1')
        self.lesson = Lesson.objects.create(course=self.course, title='Lesson 1', slug='lesson-1')
        self.topic = Topic.objects.create(lesson=self.lesson, title='Topic 1', slug='topic-1')
        self.flashcard = Flashcard.objects.create(topic=self.topic, question='Q1', answer='A1')
        self.box = LeitnerBox.objects.create(title='Box 1')
        self.box.flashcards.add(self.flashcard)
        self.client = Client()
        self.client.login(username='testuser', password='password')

    def test_record_progress(self):
        url = reverse('leitner:record_progress')
        response = self.client.post(url, {
            'card_id': self.flashcard.id,
            'box_id': self.box.id,
            'status': 3
        })
        self.assertEqual(response.status_code, 200)
        self.assertTrue(response.json()['success'])

        progress = UserProgress.objects.get(user=self.user, card=self.flashcard)
        self.assertEqual(progress.last_status, 3)
        self.assertIsNotNone(progress.next_review)
