<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()> _
Partial Class DateTimePickerControl
    Inherits System.Windows.Forms.Form

    'Form overrides dispose to clean up the component list.
    <System.Diagnostics.DebuggerNonUserCode()> _
    Protected Overrides Sub Dispose(ByVal disposing As Boolean)
        Try
            If disposing AndAlso components IsNot Nothing Then
                components.Dispose()
            End If
        Finally
            MyBase.Dispose(disposing)
        End Try
    End Sub

    'Required by the Windows Form Designer
    Private components As System.ComponentModel.IContainer

    'NOTE: The following procedure is required by the Windows Form Designer
    'It can be modified using the Windows Form Designer.  
    'Do not modify it using the code editor.
    <System.Diagnostics.DebuggerStepThrough()> _
    Private Sub InitializeComponent()
        DateTimePicker1 = New DateTimePicker()
        Label1 = New Label()
        TextBoxDateSelectedDisplay = New TextBox()
        SuspendLayout()
        ' 
        ' DateTimePicker1
        ' 
        DateTimePicker1.Location = New Point(125, 35)
        DateTimePicker1.Name = "DateTimePicker1"
        DateTimePicker1.Size = New Size(287, 23)
        DateTimePicker1.TabIndex = 0
        ' 
        ' Label1
        ' 
        Label1.AutoSize = True
        Label1.Font = New Font("Microsoft Sans Serif", 14.25F, FontStyle.Regular, GraphicsUnit.Point, CByte(0))
        Label1.Location = New Point(12, 263)
        Label1.Name = "Label1"
        Label1.Size = New Size(220, 24)
        Label1.TabIndex = 1
        Label1.Text = "The date you selected is:"
        ' 
        ' TextBoxDateSelectedDisplay
        ' 
        TextBoxDateSelectedDisplay.Location = New Point(238, 264)
        TextBoxDateSelectedDisplay.Name = "TextBoxDateSelectedDisplay"
        TextBoxDateSelectedDisplay.Size = New Size(274, 23)
        TextBoxDateSelectedDisplay.TabIndex = 2
        ' 
        ' DateTimePickerControl
        ' 
        AutoScaleDimensions = New SizeF(7F, 15F)
        AutoScaleMode = AutoScaleMode.Font
        BackColor = Color.SaddleBrown
        ClientSize = New Size(524, 324)
        Controls.Add(TextBoxDateSelectedDisplay)
        Controls.Add(Label1)
        Controls.Add(DateTimePicker1)
        Name = "DateTimePickerControl"
        Text = "DateTimePickerControl"
        ResumeLayout(False)
        PerformLayout()
    End Sub

    Friend WithEvents DateTimePicker1 As DateTimePicker
    Friend WithEvents Label1 As Label
    Friend WithEvents TextBoxDateSelectedDisplay As TextBox
End Class
