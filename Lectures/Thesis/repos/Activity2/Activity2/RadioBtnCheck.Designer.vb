<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()> _
Partial Class RadioBtnCheck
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
        Label1 = New Label()
        Label2 = New Label()
        Label3 = New Label()
        Label4 = New Label()
        Label5 = New Label()
        foodA = New RadioButton()
        foodB = New RadioButton()
        A_Chicken = New CheckBox()
        A_Fries = New CheckBox()
        A_Coke = New CheckBox()
        A_Side = New CheckBox()
        A_Pizza = New CheckBox()
        B_HaloHalo = New CheckBox()
        B_Chicken = New CheckBox()
        B_Carbonara = New CheckBox()
        B_Fries = New CheckBox()
        B_Pizza = New CheckBox()
        Label6 = New Label()
        DisplayPictureBox = New PictureBox()
        ClearBtn = New Button()
        ExitBtn = New Button()
        PriceTextBox = New TextBox()
        DiscountTextBox = New TextBox()
        Label7 = New Label()
        Label8 = New Label()
        CType(DisplayPictureBox, ComponentModel.ISupportInitialize).BeginInit()
        SuspendLayout()
        ' 
        ' Label1
        ' 
        Label1.AutoSize = True
        Label1.Font = New Font("Microsoft Sans Serif", 14.25F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label1.Location = New Point(179, 30)
        Label1.Name = "Label1"
        Label1.Size = New Size(305, 24)
        Label1.TabIndex = 0
        Label1.Text = "ABC Food Ordering Application"
        ' 
        ' Label2
        ' 
        Label2.AutoSize = True
        Label2.Font = New Font("Segoe UI", 9F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label2.Location = New Point(65, 88)
        Label2.Name = "Label2"
        Label2.Size = New Size(110, 15)
        Label2.TabIndex = 1
        Label2.Text = "Food Order Choice"
        ' 
        ' Label3
        ' 
        Label3.AutoSize = True
        Label3.Font = New Font("Segoe UI", 9F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label3.Location = New Point(65, 181)
        Label3.Name = "Label3"
        Label3.Size = New Size(81, 15)
        Label3.TabIndex = 2
        Label3.Text = "Order Details"
        ' 
        ' Label4
        ' 
        Label4.AutoSize = True
        Label4.Font = New Font("Segoe UI", 9F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label4.Location = New Point(396, 129)
        Label4.Name = "Label4"
        Label4.Size = New Size(92, 15)
        Label4.TabIndex = 3
        Label4.Text = "Food Bundles A"
        ' 
        ' Label5
        ' 
        Label5.AutoSize = True
        Label5.Font = New Font("Segoe UI", 9F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label5.Location = New Point(397, 302)
        Label5.Name = "Label5"
        Label5.Size = New Size(92, 15)
        Label5.TabIndex = 4
        Label5.Text = "Food Bundles B"
        ' 
        ' foodA
        ' 
        foodA.AutoSize = True
        foodA.Location = New Point(89, 115)
        foodA.Name = "foodA"
        foodA.Size = New Size(103, 19)
        foodA.TabIndex = 5
        foodA.TabStop = True
        foodA.Text = "Food Bundle A"
        foodA.UseVisualStyleBackColor = True
        ' 
        ' foodB
        ' 
        foodB.AutoSize = True
        foodB.Location = New Point(89, 140)
        foodB.Name = "foodB"
        foodB.Size = New Size(102, 19)
        foodB.TabIndex = 6
        foodB.TabStop = True
        foodB.Text = "Food Bundle B"
        foodB.UseVisualStyleBackColor = True
        ' 
        ' A_Chicken
        ' 
        A_Chicken.AutoSize = True
        A_Chicken.Location = New Point(427, 147)
        A_Chicken.Name = "A_Chicken"
        A_Chicken.Size = New Size(134, 19)
        A_Chicken.TabIndex = 7
        A_Chicken.Text = "10 pcs Fried Chicken"
        A_Chicken.UseVisualStyleBackColor = True
        ' 
        ' A_Fries
        ' 
        A_Fries.AutoSize = True
        A_Fries.Location = New Point(427, 172)
        A_Fries.Name = "A_Fries"
        A_Fries.Size = New Size(91, 19)
        A_Fries.TabIndex = 8
        A_Fries.Text = "1 Large Fries"
        A_Fries.UseVisualStyleBackColor = True
        ' 
        ' A_Coke
        ' 
        A_Coke.AutoSize = True
        A_Coke.Location = New Point(427, 197)
        A_Coke.Name = "A_Coke"
        A_Coke.Size = New Size(74, 19)
        A_Coke.TabIndex = 9
        A_Coke.Text = "1.5 Coke "
        A_Coke.UseVisualStyleBackColor = True
        ' 
        ' A_Side
        ' 
        A_Side.AutoSize = True
        A_Side.Location = New Point(427, 222)
        A_Side.Name = "A_Side"
        A_Side.Size = New Size(94, 19)
        A_Side.TabIndex = 10
        A_Side.Text = "4 Side Dishes"
        A_Side.UseVisualStyleBackColor = True
        ' 
        ' A_Pizza
        ' 
        A_Pizza.AutoSize = True
        A_Pizza.Location = New Point(427, 247)
        A_Pizza.Name = "A_Pizza"
        A_Pizza.Size = New Size(92, 19)
        A_Pizza.TabIndex = 11
        A_Pizza.Text = "Special Pizza"
        A_Pizza.UseVisualStyleBackColor = True
        ' 
        ' B_HaloHalo
        ' 
        B_HaloHalo.AutoSize = True
        B_HaloHalo.Location = New Point(427, 320)
        B_HaloHalo.Name = "B_HaloHalo"
        B_HaloHalo.Size = New Size(132, 19)
        B_HaloHalo.TabIndex = 16
        B_HaloHalo.Text = "3 Cups of Halo Halo"
        B_HaloHalo.UseVisualStyleBackColor = True
        ' 
        ' B_Chicken
        ' 
        B_Chicken.AutoSize = True
        B_Chicken.Location = New Point(427, 345)
        B_Chicken.Name = "B_Chicken"
        B_Chicken.Size = New Size(128, 19)
        B_Chicken.TabIndex = 15
        B_Chicken.Text = "6 pcs Fried Chicken"
        B_Chicken.UseVisualStyleBackColor = True
        ' 
        ' B_Carbonara
        ' 
        B_Carbonara.AutoSize = True
        B_Carbonara.Location = New Point(427, 370)
        B_Carbonara.Name = "B_Carbonara"
        B_Carbonara.Size = New Size(156, 19)
        B_Carbonara.TabIndex = 14
        B_Carbonara.Text = "1 Family Pack Carbonara"
        B_Carbonara.UseVisualStyleBackColor = True
        ' 
        ' B_Fries
        ' 
        B_Fries.AutoSize = True
        B_Fries.Location = New Point(427, 395)
        B_Fries.Name = "B_Fries"
        B_Fries.Size = New Size(125, 19)
        B_Fries.TabIndex = 13
        B_Fries.Text = "1 Family Pack Fries"
        B_Fries.UseVisualStyleBackColor = True
        ' 
        ' B_Pizza
        ' 
        B_Pizza.AutoSize = True
        B_Pizza.Location = New Point(427, 420)
        B_Pizza.Name = "B_Pizza"
        B_Pizza.Size = New Size(161, 19)
        B_Pizza.TabIndex = 12
        B_Pizza.Text = "1 Medium Hawaiian Pizza"
        B_Pizza.UseVisualStyleBackColor = True
        ' 
        ' Label6
        ' 
        Label6.AutoSize = True
        Label6.Location = New Point(33, 349)
        Label6.Name = "Label6"
        Label6.Size = New Size(73, 15)
        Label6.TabIndex = 17
        Label6.Text = "Order Image"
        ' 
        ' DisplayPictureBox
        ' 
        DisplayPictureBox.Location = New Point(143, 272)
        DisplayPictureBox.Name = "DisplayPictureBox"
        DisplayPictureBox.Size = New Size(200, 200)
        DisplayPictureBox.TabIndex = 18
        DisplayPictureBox.TabStop = False
        ' 
        ' ClearBtn
        ' 
        ClearBtn.Location = New Point(89, 494)
        ClearBtn.Name = "ClearBtn"
        ClearBtn.Size = New Size(121, 48)
        ClearBtn.TabIndex = 19
        ClearBtn.Text = "Clear"
        ClearBtn.UseVisualStyleBackColor = True
        ' 
        ' ExitBtn
        ' 
        ExitBtn.Location = New Point(257, 494)
        ExitBtn.Name = "ExitBtn"
        ExitBtn.Size = New Size(121, 48)
        ExitBtn.TabIndex = 20
        ExitBtn.Text = "Exit"
        ExitBtn.UseVisualStyleBackColor = True
        ' 
        ' PriceTextBox
        ' 
        PriceTextBox.Location = New Point(165, 205)
        PriceTextBox.Name = "PriceTextBox"
        PriceTextBox.Size = New Size(167, 23)
        PriceTextBox.TabIndex = 21
        ' 
        ' DiscountTextBox
        ' 
        DiscountTextBox.Location = New Point(165, 234)
        DiscountTextBox.Name = "DiscountTextBox"
        DiscountTextBox.Size = New Size(167, 23)
        DiscountTextBox.TabIndex = 22
        ' 
        ' Label7
        ' 
        Label7.AutoSize = True
        Label7.Font = New Font("Segoe UI", 9F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label7.Location = New Point(89, 210)
        Label7.Name = "Label7"
        Label7.Size = New Size(35, 15)
        Label7.TabIndex = 23
        Label7.Text = "Price"
        ' 
        ' Label8
        ' 
        Label8.AutoSize = True
        Label8.Font = New Font("Segoe UI", 9F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label8.Location = New Point(89, 237)
        Label8.Name = "Label8"
        Label8.Size = New Size(56, 15)
        Label8.TabIndex = 24
        Label8.Text = "Discount"
        ' 
        ' RadioBtnCheck
        ' 
        AutoScaleDimensions = New SizeF(7F, 15F)
        AutoScaleMode = AutoScaleMode.Font
        BackColor = Color.FromArgb(CByte(255), CByte(255), CByte(128))
        ClientSize = New Size(636, 567)
        Controls.Add(Label8)
        Controls.Add(Label7)
        Controls.Add(DiscountTextBox)
        Controls.Add(PriceTextBox)
        Controls.Add(ExitBtn)
        Controls.Add(ClearBtn)
        Controls.Add(DisplayPictureBox)
        Controls.Add(Label6)
        Controls.Add(B_HaloHalo)
        Controls.Add(B_Chicken)
        Controls.Add(B_Carbonara)
        Controls.Add(B_Fries)
        Controls.Add(B_Pizza)
        Controls.Add(A_Pizza)
        Controls.Add(A_Side)
        Controls.Add(A_Coke)
        Controls.Add(A_Fries)
        Controls.Add(A_Chicken)
        Controls.Add(foodB)
        Controls.Add(foodA)
        Controls.Add(Label5)
        Controls.Add(Label4)
        Controls.Add(Label3)
        Controls.Add(Label2)
        Controls.Add(Label1)
        Name = "RadioBtnCheck"
        Text = "RadioBtnCheck"
        CType(DisplayPictureBox, ComponentModel.ISupportInitialize).EndInit()
        ResumeLayout(False)
        PerformLayout()
    End Sub

    Friend WithEvents Label1 As Label
    Friend WithEvents Label2 As Label
    Friend WithEvents Label3 As Label
    Friend WithEvents Label4 As Label
    Friend WithEvents Label5 As Label
    Friend WithEvents foodA As RadioButton
    Friend WithEvents foodB As RadioButton
    Friend WithEvents A_Chicken As CheckBox
    Friend WithEvents A_Fries As CheckBox
    Friend WithEvents A_Coke As CheckBox
    Friend WithEvents A_Side As CheckBox
    Friend WithEvents A_Pizza As CheckBox
    Friend WithEvents B_HaloHalo As CheckBox
    Friend WithEvents B_Chicken As CheckBox
    Friend WithEvents B_Carbonara As CheckBox
    Friend WithEvents B_Fries As CheckBox
    Friend WithEvents B_Pizza As CheckBox
    Friend WithEvents Label6 As Label
    Friend WithEvents DisplayPictureBox As PictureBox
    Friend WithEvents ClearBtn As Button
    Friend WithEvents CheckBox11 As CheckBox
    Friend WithEvents CheckBox12 As CheckBox
    Friend WithEvents CheckBox13 As CheckBox
    Friend WithEvents CheckBox14 As CheckBox
    Friend WithEvents CheckBox15 As CheckBox
    Friend WithEvents ExitBtn As Button
    Friend WithEvents PriceTextBox As TextBox
    Friend WithEvents DiscountTextBox As TextBox
    Friend WithEvents Label7 As Label
    Friend WithEvents Label8 As Label
End Class
