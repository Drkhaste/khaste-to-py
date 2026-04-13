from django.urls import path
from . import views

app_name = 'leitner'

urlpatterns = [
    path('', views.dashboard, name='dashboard'),
    path('study/<int:box_id>/<str:mode>/', views.study_view, name='study'),
    path('record/', views.record_progress, name='record_progress'),
]
