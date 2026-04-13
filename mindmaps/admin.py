from django.contrib import admin
from .models import MindMap

@admin.register(MindMap)
class MindMapAdmin(admin.ModelAdmin):
    list_display = ('title', 'layout', 'created_at')
