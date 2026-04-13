from django.contrib import admin
from .models import Course, Lesson, Topic, SectionType, TopicSection, Flashcard, Test

class LessonInline(admin.TabularInline):
    model = Lesson
    extra = 1
    prepopulated_fields = {"slug": ("title",)}

@admin.register(Course)
class CourseAdmin(admin.ModelAdmin):
    list_display = ('title', 'slug')
    prepopulated_fields = {"slug": ("title",)}
    inlines = [LessonInline]

class TopicInline(admin.TabularInline):
    model = Topic
    extra = 1
    prepopulated_fields = {"slug": ("title",)}

@admin.register(Lesson)
class LessonAdmin(admin.ModelAdmin):
    list_display = ('title', 'course', 'order')
    list_filter = ('course',)
    prepopulated_fields = {"slug": ("title",)}
    inlines = [TopicInline]

class TopicSectionInline(admin.StackedInline):
    model = TopicSection
    extra = 1

class FlashcardInline(admin.TabularInline):
    model = Flashcard
    extra = 1

class TestInline(admin.StackedInline):
    model = Test
    extra = 1

@admin.register(Topic)
class TopicAdmin(admin.ModelAdmin):
    list_display = ('title', 'lesson', 'order')
    list_filter = ('lesson__course', 'lesson')
    prepopulated_fields = {"slug": ("title",)}
    inlines = [TopicSectionInline, FlashcardInline, TestInline]

@admin.register(SectionType)
class SectionTypeAdmin(admin.ModelAdmin):
    list_display = ('title', 'icon_class', 'is_starred')

admin.site.register(Flashcard)
admin.site.register(Test)
