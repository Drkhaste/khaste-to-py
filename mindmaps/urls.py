from django.urls import path
from . import views

app_name = 'mindmaps'

urlpatterns = [
    path('<int:pk>/', views.mindmap_detail, name='detail'),
]
