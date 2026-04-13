from django.shortcuts import render, get_object_or_404
from django.views.generic import ListView, DetailView
from .models import Course, Lesson, Topic

class CourseListView(ListView):
    model = Course
    template_name = 'courses/course_list.html'
    context_object_name = 'courses'

class CourseDetailView(DetailView):
    model = Course
    template_name = 'courses/course_detail.html'
    slug_url_kwarg = 'course_slug'

class LessonDetailView(DetailView):
    model = Lesson
    template_name = 'courses/lesson_detail.html'

    def get_object(self):
        return get_object_or_404(Lesson, course__slug=self.kwargs['course_slug'], slug=self.kwargs['lesson_slug'])

class TopicDetailView(DetailView):
    model = Topic
    template_name = 'courses/topic_detail.html'

    def get_object(self):
        return get_object_or_404(Topic, lesson__course__slug=self.kwargs['course_slug'], lesson__slug=self.kwargs['lesson_slug'], slug=self.kwargs['topic_slug'])

def topic_tests_view(request, course_slug, lesson_slug, topic_slug):
    topic = get_object_or_404(Topic, lesson__course__slug=course_slug, lesson__slug=lesson_slug, slug=topic_slug)
    tests = topic.tests.all()
    return render(request, 'courses/topic_tests.html', {'topic': topic, 'tests': tests})
