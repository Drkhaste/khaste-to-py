from django.urls import path
from . import views

app_name = 'courses'

urlpatterns = [
    path('', views.CourseListView.as_view(), name='course_list'),
    path('study/<slug:course_slug>/', views.CourseDetailView.as_view(), name='course_detail'),
    path('study/<slug:course_slug>/<slug:lesson_slug>/', views.LessonDetailView.as_view(), name='lesson_detail'),
    path('study/<slug:course_slug>/<slug:lesson_slug>/<slug:topic_slug>/', views.TopicDetailView.as_view(), name='topic_detail'),
    path('test/<slug:course_slug>/<slug:lesson_slug>/<slug:topic_slug>/', views.topic_tests_view, name='topic_tests'),
]
